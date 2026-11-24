<?php

namespace App\Http\Requests;

use App\Models\Solicitud;
use App\Rules\CaptchaValido;
use App\Support\Captcha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lo que se acepta del formulario «Queremos escucharte».
 *
 * TRES CAPAS contra el spam, de la más barata a la más cara:
 *
 *   1. el tope de 5 envíos por minuto e IP (routes/web.php, throttle:formulario)
 *   2. la TRAMPA: un campo `sitio_web` que la persona no ve y un robot llena
 *   3. el CAPTCHA, solo si hay llaves en el .env (App\Support\Captcha). Sin
 *      llaves no se pide nada y el formulario funciona igual: está listo para
 *      encenderse escribiendo las llaves, sin tocar código.
 */
class SolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'nombre' => ['required', 'string', 'max:160'],
            'localidad' => ['required', 'string', 'max:160'],
            // Un teléfono de México con lada, escrito como se dicte: con o sin
            // espacios, guiones, paréntesis o +52. Entre 8 y 15 dígitos.
            'telefono' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+\-.]{8,40}$/'],
            'tema' => ['required', 'string', Rule::in(Solicitud::TEMAS)],
            'descripcion' => ['required', 'string', 'max:3000'],
            'aviso' => ['accepted'],
            // La trampa: tiene que llegar vacía.
            'sitio_web' => ['nullable', 'prohibited'],
        ];

        $captcha = app(Captcha::class);

        if ($captcha->activo()) {
            $reglas[$captcha->campo()] = ['required', 'string', new CaptchaValido($captcha)];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $captcha = app(Captcha::class);

        return [
            'nombre.required' => 'Escribe tu nombre completo.',
            'localidad.required' => 'Escribe tu comunidad o localidad.',
            'telefono.required' => 'Escribe un teléfono para poder contactarte.',
            'telefono.regex' => 'Escribe el teléfono con su lada, solo números (por ejemplo 279 123 4567).',
            'tema.required' => 'Elige un tema.',
            'tema.in' => 'Elige un tema de la lista.',
            'descripcion.required' => 'Cuéntanos tu necesidad.',
            'descripcion.max' => 'La descripción es muy larga: resúmela un poco (hasta 3,000 caracteres).',
            'aviso.accepted' => 'Para enviar tu solicitud necesitamos tu autorización sobre el aviso de privacidad.',
            'sitio_web.prohibited' => 'No pudimos enviar tu solicitud. Inténtalo de nuevo.',
            $captcha->campo().'.required' => 'Marca la casilla de verificación antes de enviar.',
        ];
    }

    /** Con al menos 8 dígitos de verdad (los signos no cuentan). */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $digitos = preg_replace('/\D+/', '', (string) $this->input('telefono'));

            if ($this->filled('telefono') && (strlen((string) $digitos) < 8 || strlen((string) $digitos) > 15)) {
                $validator->errors()->add('telefono', 'Escribe el teléfono con su lada, solo números (por ejemplo 279 123 4567).');
            }
        });
    }
}
