<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * EL ÚNICO SITIO DEL PROYECTO QUE SABE QUÉ CAPTCHA SE ESTÁ USANDO.
 *
 * La vista pinta un widget, la validación exige un vale y los dos preguntan
 * aquí. Ni una ni otra nombra a Google ni a Cloudflare: por eso cambiar de
 * proveedor es una línea del .env y no una ronda de ediciones repartidas.
 *
 * Qué cambia de un proveedor a otro, y está todo en config/captcha.php:
 *
 *   · el script que pinta el widget          `script()`
 *   · la clase que ese script busca          `clase()`
 *   · el campo que llega en el POST          `campo()`
 *   · la dirección donde se canjea el vale   (privada, la usa `verifica()`)
 *
 * Lo que NO cambia es la forma de la respuesta: los dos contestan un JSON con
 * `success` booleano. Esa coincidencia es la que hace que un solo `verifica()`
 * sirva para ambos, y es de los dos proveedores, no una suposición de aquí.
 *
 * SIN ESTADO Y SIN CONSTRUCTOR: se resuelve del contenedor cada vez y lee de
 * `config()`, para que una prueba pueda cambiar el proveedor con `config([...])`
 * y el objeto siguiente ya lo vea.
 */
class Captcha
{
    /**
     * DECIDE QUÉ PROVEEDOR MANDA. Devuelve su nombre, o '' si no hay ninguno.
     *
     * ════════════════════════════════════════════════════════════════════════
     * ES `static` Y RECIBE LA CONFIGURACIÓN EN VEZ DE LEERLA, Y ESO NO ES UN
     * CAPRICHO DE ESTILO
     * ════════════════════════════════════════════════════════════════════════
     * `config/csp.php` tiene que llegar exactamente a la misma conclusión que
     * esta clase —si no, el sitio pinta el widget de un proveedor y le abre la
     * política de seguridad al otro, y el reto no se ve—. Pero ese archivo se
     * evalúa MIENTRAS se carga la configuración: no hay contenedor, no hay
     * `config()`, no hay nada que resolver.
     *
     * Sin dependencias y con el array por parámetro, esa llamada es posible: el
     * autocargador de Composer ya está en pie mucho antes que la configuración.
     * Así la regla vive UNA sola vez y los dos lados no pueden discrepar.
     *
     * ════════════════════════════════════════════════════════════════════════
     * LAS TRES RESPUESTAS
     * ════════════════════════════════════════════════════════════════════════
     *   'auto'      se recorre `orden` y gana EL PRIMERO CON SUS DOS LLAVES.
     *               Es lo que hace que retirar las llaves de Google —vaciarlas,
     *               borrarlas o comentarlas— pase el sitio a Turnstile solo.
     *   un nombre   ese y solo ese, y apagado si le faltan llaves. Nunca cae de
     *               vuelta al otro: quien fuerza un proveedor quiere ESE, y un
     *               respaldo silencioso sería cambiarle el captcha sin decírselo.
     *   ''          apagado. VACÍO NO ES «elige tú», ES «ninguno»: el freno de
     *               mano para un día malo, y lo que usa phpunit.xml.
     *
     * @param  array<string, mixed>  $config  El contenido de config/captcha.php.
     */
    public static function resuelve(array $config): string
    {
        $pedido = trim((string) ($config['proveedor'] ?? ''));

        if ($pedido === '') {
            return '';
        }

        $candidatos = $pedido === 'auto'
            ? (array) ($config['orden'] ?? [])
            : [$pedido];

        foreach ($candidatos as $nombre) {
            $ajustes = $config['proveedores'][$nombre] ?? null;

            if ($ajustes !== null
                && filled($ajustes['site_key'] ?? null)
                && filled($ajustes['secret_key'] ?? null)) {
                return (string) $nombre;
            }
        }

        return '';
    }

    /**
     * ¿Hay captcha que pintar y que exigir?
     *
     * Es `resuelve()` habiendo encontrado a alguien. Y como esa función solo
     * devuelve un nombre cuando ese proveedor tiene SUS DOS LLAVES, media
     * configuración cuenta como apagado — que es lo que hay que querer: un
     * widget sin secreto en el servidor rechazaría a todo el mundo.
     */
    public function activo(): bool
    {
        return $this->proveedor() !== '';
    }

    /** 'recaptcha', 'turnstile' o '' si está apagado. */
    public function proveedor(): string
    {
        return self::resuelve((array) config('captcha', []));
    }

    /** La llave PÚBLICA. Es la única de las dos que puede salir en el HTML. */
    public function siteKey(): string
    {
        return (string) ($this->ajustes()['site_key'] ?? '');
    }

    /** La dirección del script que pinta el widget. */
    public function script(): string
    {
        return (string) ($this->ajustes()['script'] ?? '');
    }

    /** La clase que el script del proveedor busca para pintarse encima. */
    public function clase(): string
    {
        return (string) ($this->ajustes()['clase'] ?? '');
    }

    /** Cómo se llama, en el POST, el vale que el widget añade al formulario. */
    public function campo(): string
    {
        return (string) ($this->ajustes()['campo'] ?? '');
    }

    /**
     * Canjea el vale con el proveedor. `true` = se puede guardar la solicitud.
     *
     * ════════════════════════════════════════════════════════════════════════
     * TRES RESULTADOS, NO DOS, Y ES LO IMPORTANTE DE ESTE MÉTODO
     * ════════════════════════════════════════════════════════════════════════
     *   1. EL VALE ES BUENO            -> true
     *   2. EL VALE ES MALO O NO VIENE  -> false, siempre. Es el caso que se
     *      está intentando atajar: sin vale no se entra.
     *   3. NO SE PUDO SABER (el proveedor no contesta, o tarda más que
     *      `captcha.timeout`) -> lo decide `captcha.rechazar_si_falla`, que de
     *      fábrica DEJA PASAR y lo registra.
     *
     * El tercero es el que se olvida al escribir esto, y es el que más caro
     * sale. Tratar «Google está caído» como «eres un robot» convierte una caída
     * ajena en cero solicitudes durante horas, sin que nadie se entere: desde
     * fuera solo se ve un formulario que no funciona. Es la misma decisión que
     * ya está tomada para el correo en `ContactoController::avisa()`, y por el
     * mismo motivo.
     *
     * EL `score` SE MIRA CUANDO VIENE. Solo lo manda reCAPTCHA v3, y ahí
     * `success: true` significa «la petición se entiende», no «es una persona»:
     * la información está en el número. Un código que solo mirara `success`
     * daría por bueno a cualquier robot con una llave v3. Este proyecto espera
     * una llave v2, que no manda `score`, así que lo normal es que esta rama no
     * se use nunca — está para que la equivocación no sea un agujero.
     */
    public function verifica(?string $vale, ?string $ip = null): bool
    {
        if (! $this->activo()) {
            return true;
        }

        // Sin vale no hace falta molestar al proveedor: ya se sabe la respuesta.
        if (blank($vale)) {
            return false;
        }

        $ajustes = $this->ajustes();

        try {
            $respuesta = Http::asForm()
                ->timeout((int) config('captcha.timeout', 5))
                ->post((string) $ajustes['verificacion'], [
                    'secret' => (string) $ajustes['secret_key'],
                    'response' => $vale,
                    // Opcional en los dos proveedores y útil en los dos: es una
                    // señal más para ellos. Si el sitio está detrás de un proxy
                    // sin TRUSTED_PROXIES puesto, aquí llega la IP del proxy;
                    // no pasa nada, es un dato de apoyo y no la decisión.
                    'remoteip' => $ip,
                ]);
        } catch (Throwable $fallo) {
            // Caso 3: no se pudo saber.
            return $this->cuandoNoSeSabe('El proveedor del captcha no respondió.', [
                'proveedor' => config('captcha.proveedor'),
                'motivo' => $fallo->getMessage(),
            ]);
        }

        if ($respuesta->failed()) {
            // Caso 3 también: un 500 del proveedor no es culpa de quien envía.
            return $this->cuandoNoSeSabe('El proveedor del captcha devolvió un error.', [
                'proveedor' => config('captcha.proveedor'),
                'estado' => $respuesta->status(),
            ]);
        }

        if ($respuesta->json('success') !== true) {
            /*
             * Caso 2. Se registra el motivo que da el proveedor porque es la
             * única forma de distinguir «un robot lo intentó» de «el secreto del
             * .env está mal», y las dos cosas se ven igual desde fuera: el
             * formulario rechaza a todo el mundo.
             *
             * El que hay que buscar en el log es `invalid-input-secret`: ese no
             * es un ataque, es una llave mal pegada.
             */
            Log::info('Captcha no superado.', [
                'proveedor' => config('captcha.proveedor'),
                'errores' => $respuesta->json('error-codes', []),
            ]);

            return false;
        }

        $umbral = $ajustes['umbral'] ?? null;
        $puntuacion = $respuesta->json('score');

        if ($umbral !== null && $puntuacion !== null && (float) $puntuacion < (float) $umbral) {
            Log::info('Captcha superado pero con puntuación baja.', [
                'proveedor' => config('captcha.proveedor'),
                'puntuacion' => $puntuacion,
                'umbral' => $umbral,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Los orígenes que la CSP tiene que permitir para el proveedor activo.
     *
     * OJO CON DE DÓNDE SALE ESTO. La cabecera de verdad la arma config/csp.php,
     * que lee la lista de config/captcha.php por su cuenta —con un `require`— y
     * NO llama a este método. No podría: los archivos de configuración se
     * evalúan antes de que exista el contenedor.
     *
     * Este método está para lo demás: las pruebas, y poder preguntar desde una
     * consola con qué orígenes se está corriendo. Lee la MISMA clave, así que
     * las dos vías no pueden discrepar.
     *
     * Devuelve [] con el captcha apagado, y así la política del sitio público se
     * queda tan corta como estaba.
     *
     * @return list<string>
     */
    public function origenesCsp(): array
    {
        if (! $this->activo()) {
            return [];
        }

        return array_values(array_filter((array) ($this->ajustes()['csp'] ?? [])));
    }

    /**
     * Caso 3 en un solo sitio: se registra siempre y se decide según el .env.
     *
     * @param  array<string, mixed>  $contexto
     */
    private function cuandoNoSeSabe(string $mensaje, array $contexto): bool
    {
        $rechaza = (bool) config('captcha.rechazar_si_falla', false);

        // `warning` y no `error`: no está roto el proyecto, está caído un
        // tercero. Pero tiene que verse en el log, porque mientras dure el sitio
        // está aceptando envíos sin comprobar (o rechazándolos todos).
        Log::warning($mensaje, $contexto + ['se_rechaza_el_envio' => $rechaza]);

        return ! $rechaza;
    }

    /**
     * La configuración del proveedor que ganó, o [] si no ganó ninguno.
     *
     * PASA POR `resuelve()` Y NO POR `config('captcha.proveedor')` A SECAS. Con
     * el modo 'auto' esa clave vale literalmente «auto», que no es el nombre de
     * ningún proveedor: leerla directamente devolvería [] siempre y el captcha
     * no se encendería nunca.
     *
     * @return array<string, mixed>
     */
    private function ajustes(): array
    {
        $proveedor = $this->proveedor();

        if ($proveedor === '') {
            return [];
        }

        return (array) config('captcha.proveedores.'.$proveedor, []);
    }
}
