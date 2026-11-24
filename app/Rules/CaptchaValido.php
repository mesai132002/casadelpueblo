<?php

namespace App\Rules;

use App\Support\Captcha;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * La regla que exige el vale del captcha, sea de quien sea.
 *
 * SE ESCRIBIÓ COMO REGLA Y NO COMO UN `if` EN EL CONTROLADOR por dos motivos
 * que se notan enseguida:
 *
 *   · El error sale por donde salen todos los demás. `formularios.js` ya sabe
 *     pintar un 422 de Laravel junto al campo que lo causó, así que el fallo del
 *     captcha aparece debajo del widget sin tocar una línea de JavaScript.
 *   · No se guarda nada antes de comprobarlo. La validación corre ENTERA antes
 *     del `Contacto::create()`, así que un envío sin vale no llega ni a tocar la
 *     base ni a mandar correo.
 *
 * ESTA REGLA JUZGA UN VALE QUE YA LLEGÓ, y no se ocupa de que falte. De eso se
 * encarga el `required` que `DiagnosticoRequest::reglaDelCaptcha()` pone delante,
 * y no es un adorno: Laravel NO ejecuta una regla de objeto cuando el campo no
 * viene, que es exactamente lo que manda un robot. El motivo largo está en ese
 * método.
 *
 * Aun así aprueba con el captcha apagado —`Captcha::verifica()` devuelve `true`
 * sin mirar nada—, y esa coherencia se deja puesta a propósito: si algún día esta
 * regla se usa desde otro formulario y alguien olvida el `activo()`, el resultado
 * es un formulario que funciona, no uno que nadie puede enviar.
 */
class CaptchaValido implements ValidationRule
{
    public function __construct(private readonly Captcha $captcha) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->captcha->verifica(is_string($value) ? $value : null, request()->ip())) {
            return;
        }

        /*
         * EL MENSAJE NO DICE «error de validación»: dice qué hacer. Quien lo lee
         * casi siempre es una persona real cuyo vale caducó —los dos proveedores
         * los dan por buenos unos minutos y solo UNA vez— o que envió dos veces
         * seguidas. La solución real es volver a marcar la casilla, así que eso
         * es lo que se le pide, sin hablarle de captchas ni de vales.
         */
        $fail('Vuelve a marcar la casilla de verificación y envía de nuevo.');
    }
}
