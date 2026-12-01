{{--
    EL CAPTCHA DEL FORMULARIO — listo para colocarse.

    SIN LLAVES EN EL .env NO PINTA NADA: ni el recuadro, ni el guion, ni el
    hueco del error. Con las de reCAPTCHA (RECAPTCHA_SITE_KEY y
    RECAPTCHA_SECRET_KEY) o Turnstile, sale aquí solo, en el paso 3 justo antes
    del botón: «acepto → demuestro que soy una persona → envío».

    Quien decide si vale es el servidor (App\Rules\CaptchaValido, desde
    SolicitudRequest). Los orígenes que necesita el navegador los añade solos
    config/csp.php.
--}}
@php($captcha = app(\App\Support\Captcha::class))
@if ($captcha->activo())
  <div class="cp-captcha">
    <div class="{{ $captcha->clase() }}" data-sitekey="{{ $captcha->siteKey() }}" data-theme="light"></div>
  </div>
  <p class="cp-error" data-error="{{ $captcha->campo() }}">{{ $errors->first($captcha->campo()) }}</p>

  @push('scripts')
    <script src="{{ $captcha->script() }}" async defer></script>
  @endpush
@endif
