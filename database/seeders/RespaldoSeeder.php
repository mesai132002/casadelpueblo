<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Vuelve a meter en la base el contenido respaldado por `sitio:respaldar`.
 *
 * ES LA OTRA MITAD DEL RESPALDO. Una copia de seguridad que solo sabe restaurar
 * quien la escribió no es una copia de seguridad.
 *
 * ES EL PASO DE «TRAER LOS CAMBIOS». El reparto de los dos comandos:
 *
 *     ANTES DE SUBIR (push)     php artisan sitio:respaldar
 *                               vuelca la base al repositorio.
 *     DESPUÉS DE TRAER (pull)   php artisan migrate
 *                               php artisan sitio:restaurar
 *                               mete en la base lo que traía el repositorio.
 *
 * ─────────────────────────────────────────────────────────────────────────
 * LEE JSON DESDE LA RONDA 19, Y POR QUÉ ESO IMPORTA
 * ─────────────────────────────────────────────────────────────────────────
 * Antes ejecutaba un archivo de SQL escrito para PostgreSQL. Ahora lee las
 * filas como datos y las inserta con el `query builder`, que habla el dialecto
 * del motor que tenga delante. El mismo archivo entra en PostgreSQL y en MySQL,
 * que es lo que permitió mover este proyecto de uno a otro sin escribir el
 * contenido dos veces.
 *
 * TODO OCURRE DENTRO DE UNA TRANSACCIÓN, y se vacía con `delete()` y no con
 * `truncate()`. La diferencia no es de estilo: en MySQL, `TRUNCATE` provoca un
 * commit implícito y NO se puede deshacer, así que un fallo a mitad de la
 * restauración dejaría la base vacía y sin vuelta atrás. Con `delete()` dentro
 * de la transacción, o entra todo o no entra nada.
 *
 * Y NO HACE FALTA APAGAR LAS CLAVES AJENAS: se vacía en orden inverso —los
 * hijos antes que los padres— y se llena en el orden del archivo. El orden lo
 * trae el propio respaldo, en su clave `orden`.
 *
 * PISA LO QUE HAYA. Restaurar SUSTITUYE el contenido de esta máquina por el del
 * repositorio; no mezcla. Es lo que tiene que hacer —el repositorio es la fuente
 * de verdad— y es también el motivo de que el comando `sitio:restaurar` pida
 * confirmación antes de llamar aquí. Correr este seeder a secas no la pide: es
 * la vía para guiones y para el arranque de una máquina nueva.
 *
 * NO TRAE datos personales ni usuarios, porque el respaldo no los lleva. La
 * cuenta de administración la crea SitioSeeder.
 */
class RespaldoSeeder extends Seeder
{
    /** Dónde vive el volcado. Es la misma ruta que escribe `sitio:respaldar`. */
    public const ARCHIVO = 'respaldos/contenido.json';

    /**
     * El volcado viejo, en SQL de PostgreSQL.
     *
     * SE SIGUE LEYENDO SI NO HAY JSON, y solo entonces. Es la red para quien
     * traiga un repositorio anterior a la ronda 19: sin esto, `sitio:restaurar`
     * diría «no hay respaldo» y dejaría el sitio con los textos de fábrica sin
     * que nada pareciera roto. Solo funciona en PostgreSQL, y se avisa.
     */
    public const ARCHIVO_VIEJO = 'respaldos/contenido.sql';

    /** Cuántas filas se insertan por viaje a la base. */
    private const LOTE = 100;

    public function run(): void
    {
        $archivo = database_path(self::ARCHIVO);

        if (! File::exists($archivo)) {
            $this->restauraElFormatoViejo();

            return;
        }

        $total = self::restaura($archivo);

        $arregladas = self::saneaLocales();

        if ($arregladas > 0) {
            $this->command?->line(
                'Saneadas '.$arregladas.' filas cuyo idioma traía espacios de relleno (respaldo anterior a la migración del locale).',
            );
        }

        $this->command?->info('Restauradas '.$total.' filas desde database/'.self::ARCHIVO.'.');
        $this->command?->line('Si alguna imagen no se ve, falta traer public/media: ahí están los bytes.');
    }

    /**
     * Mete en la base el contenido de un respaldo en JSON. Devuelve las filas.
     *
     * ES PÚBLICO Y ESTÁTICO, y recibe la ruta, por el mismo motivo que
     * `saneaLocales()`: para que haya una prueba que lo llame con un archivo de
     * mentira. Comprobar la restauración contra el respaldo de verdad no vale —
     * ese archivo es la copia de seguridad del jefe y una prueba no tiene por
     * qué poder tocarlo.
     *
     * TODO VA DENTRO DE UNA TRANSACCIÓN: o entra el contenido entero, o la base
     * se queda como estaba. Ver la cabecera de la clase para por qué se vacía
     * con `delete()` y no con `truncate()`.
     *
     * @return int Filas insertadas.
     */
    public static function restaura(string $archivo): int
    {
        $datos = json_decode((string) File::get($archivo), true);

        if (! is_array($datos) || ! isset($datos['tablas']) || ! is_array($datos['tablas'])) {
            throw new RuntimeException(
                'El respaldo '.$archivo.' no se puede leer: no es un JSON con la forma esperada.',
            );
        }

        /** @var array<int, string> $orden */
        $orden = array_values(array_filter(
            $datos['orden'] ?? array_keys($datos['tablas']),
            fn (mixed $tabla): bool => is_string($tabla) && self::esTablaValida($tabla),
        ));

        return DB::transaction(function () use ($datos, $orden): int {
            // Al revés para vaciar: los hijos antes que los padres.
            foreach (array_reverse($orden) as $tabla) {
                DB::table($tabla)->delete();
            }

            $insertadas = 0;

            foreach ($orden as $tabla) {
                $filas = $datos['tablas'][$tabla] ?? [];

                foreach (array_chunk($filas, self::LOTE) as $lote) {
                    DB::table($tabla)->insert($lote);
                    $insertadas += count($lote);
                }
            }

            self::sincronizaLosContadores($orden);

            return $insertadas;
        });
    }

    /**
     * Pone al día los contadores de las claves primarias. **Solo PostgreSQL.**
     *
     * Es el único resto específico de un motor que queda en todo el ciclo, y no
     * se puede quitar: al insertar filas con su `id` escrito, la secuencia de
     * PostgreSQL no se entera y sigue apuntando al 1, así que la siguiente fila
     * que alguien cree desde el panel chocaría con una del respaldo. MySQL no lo
     * necesita: su `AUTO_INCREMENT` se coloca solo por encima del mayor id
     * insertado.
     *
     * LA TABLA PUENTE SE SALTA. `etiqueta_publicacion` tiene clave primaria
     * compuesta y no tiene columna `id`; un `setval` sobre una secuencia que no
     * existe es un error que abortaría la restauración entera, y además después
     * de haber vaciado ya todas las tablas.
     *
     * @param  array<int, string>  $orden
     */
    private static function sincronizaLosContadores(array $orden): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($orden as $tabla) {
            if (! Schema::hasColumn($tabla, 'id')) {
                continue;
            }

            DB::statement(
                "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM {$tabla}), 1), true)",
                [$tabla],
            );
        }
    }

    /**
     * El camino de vuelta para un repositorio anterior a la ronda 19.
     *
     * Ejecuta el `.sql` de siempre tal cual, de una sola vez y sin partirlo por
     * «;» —partirlo es la tentación evidente y está mal: un titular con un punto
     * y coma dentro de sus comillas partiría la sentencia por la mitad—.
     */
    private function restauraElFormatoViejo(): void
    {
        $viejo = database_path(self::ARCHIVO_VIEJO);

        if (! File::exists($viejo)) {
            /*
             * SIN ARCHIVO NO SE FALLA. Una instalación nueva que corre `db:seed`
             * entero no tiene por qué tener un respaldo todavía, y reventar ahí
             * convertiría el arranque en un rompecabezas. Se dice y se sigue.
             */
            $this->command?->warn('No hay respaldo que restaurar en database/'.self::ARCHIVO.'.');

            return;
        }

        if (DB::getDriverName() !== 'pgsql') {
            $this->command?->error(
                'El único respaldo que hay es el formato viejo (database/'.self::ARCHIVO_VIEJO.'), '
                .'que es SQL de PostgreSQL y no se puede restaurar en '.DB::getDriverName().'.',
            );
            $this->command?->line(
                'Genéralo de nuevo desde la máquina que tenga PostgreSQL: php artisan sitio:respaldar',
            );

            return;
        }

        $sql = trim((string) File::get($viejo));

        if ($sql === '') {
            $this->command?->warn('El respaldo está vacío: no se ha restaurado nada.');

            return;
        }

        DB::unprepared($sql);
        self::saneaLocales();

        $this->command?->info('Contenido restaurado desde database/'.self::ARCHIVO_VIEJO.' (formato viejo).');
        $this->command?->warn('Corre php artisan sitio:respaldar para dejarlo en el formato nuevo, que sirve para los dos motores.');
    }

    /** Un nombre de tabla del archivo solo vale si existe y se llama como una tabla. */
    private static function esTablaValida(string $tabla): bool
    {
        return preg_match('/^[a-z0-9_]+$/', $tabla) === 1 && Schema::hasTable($tabla);
    }

    /**
     * QUITA LOS ESPACIOS DE RELLENO DE `contenidos_sitio.locale`.
     *
     * ─────────────────────────────────────────────────────────────────────
     * POR QUÉ UN VOLCADO PUEDE TRAER BASURA QUE ESTA BASE YA NO PRODUCE
     * ─────────────────────────────────────────────────────────────────────
     * La columna fue `char(5)` hasta la migración 2026_09_08_000100. En
     * PostgreSQL eso rellena con espacios, así que TODO volcado generado
     * antes de esa fecha lleva 500 literales `'es   '` y `'_    '` escritos
     * tal cual.
     *
     * Mientras la columna era `char`, ese relleno daba igual al insertar. Ya
     * no: en una columna `varchar` los espacios dejan de ser relleno y pasan
     * a ser PARTE DEL VALOR, así que restaurar un volcado viejo volvería a
     * meter en la base exactamente las filas que rompían el editor —y el
     * fallo no avisa: hace que «Publicar» sustituya el sitio entero por los
     * textos de fábrica.
     *
     * Un `TRIM` después de cada restauración cierra esa puerta sin obligar a
     * reescribir los respaldos que ya están en el repositorio ni a acordarse
     * de nada. Ver el §8.1 del reporte.
     *
     * ES PÚBLICO Y ESTÁTICO para que haya una prueba que lo llame con filas
     * sucias de verdad. Comprobarlo restaurando el volcado real no vale: ese
     * archivo es la copia de seguridad del jefe y una prueba no tiene por qué
     * poder tocarlo.
     *
     * @return int Filas arregladas.
     */
    public static function saneaLocales(): int
    {
        if (! Schema::hasTable('contenidos_sitio')) {
            return 0;
        }

        /*
         * SE COMPARA LA LONGITUD, NO EL TEXTO, Y ES POR MySQL (ronda 19).
         *
         * `locale <> TRIM(locale)` funcionaba en PostgreSQL y **en MySQL no
         * encuentra nada**: con un cotejo PAD SPACE —y `utf8mb4_unicode_ci` lo
         * es— los espacios del final se ignoran al comparar, así que `'es   '`
         * y `'es'` son iguales para el `<>` aunque la columna guarde los dos
         * distintos. Este saneado se habría quedado en un no-op silencioso: la
         * fila sucia seguiría ahí, y PHP sí ve la diferencia, que es donde
         * empieza el fallo que esto existe para cerrar.
         *
         * `CHAR_LENGTH` la tienen los dos motores y no la afecta el cotejo.
         */
        return DB::table('contenidos_sitio')
            ->whereRaw('CHAR_LENGTH(locale) <> CHAR_LENGTH(TRIM(locale))')
            ->update(['locale' => DB::raw('TRIM(locale)')]);
    }
}
