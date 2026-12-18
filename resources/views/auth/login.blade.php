<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Layanan Pelaporan - RSUD Pasaman Barat</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

</head>

<body class="login-page">

<div class="login-wrapper">

    <!-- =========================
         BAGIAN KIRI
    ========================== -->

    <div class="login-info">

        <div class="login-info-content">

            <img class="hospital-logo" src="{{ asset('images/logo_rsud.png') }}" alt="Logo RSUD Pasaman Barat">

            <h1>
                Layanan Pelaporan
            </h1>

            <h2>
                RSUD PASAMAN BARAT
            </h2>

            <p>
                Sistem informasi pelaporan internal untuk
                membantu meningkatkan kualitas pelayanan
                dan pengelolaan fasilitas rumah sakit.
            </p>

        </div>

    </div>


    <!-- =========================
         BAGIAN KANAN
    ========================== -->

    <div class="login-form-section">

        <div class="login-form-container">

            <!-- BRAND -->

            <div class="login-brand">

                <img class="brand-icon" src="{{ asset('images/logo_rsud.png') }}" alt="Logo RSUD Pasaman Barat">

                <div>

                    <h2>
                        Layanan Pelaporan
                    </h2>

                    <p>
                        RSUD PASAMAN BARAT
                    </p>

                </div>

            </div>


            <!-- HEADING -->

            <div class="login-heading">

                <h1>
                    Selamat Datang
                </h1>

                <p>
                    Silakan masuk untuk melanjutkan.
                </p>

            </div>


            <!-- =========================
                 ERROR
            ========================== -->

            @if ($errors->any())

                <div class="login-error">

                    {{ $errors->first() }}

                </div>

            @endif


            <!-- =========================
                 FORM LOGIN
            ========================== -->

            <form
                action="{{ route('login.process') }}"
                method="POST"
                class="login-form"
            >

                @csrf


                <!-- USERNAME -->

                <div class="login-field">

                    <label for="username">
                        Username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username"
                        required
                        autofocus
                    >

                </div>


                <!-- PASSWORD -->

                <div class="login-field">

                    <label for="password">
                        Password
                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword()"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                        >
                            <svg class="password-toggle-icon" data-password-visible="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="password-toggle-icon" data-password-visible="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                <path d="M2 12c2.3 2.4 5.6 3.6 10 3.6s7.7-1.2 10-3.6"></path>
                                <path d="m5 8-1-2"></path>
                                <path d="m10 7-.5-2"></path>
                                <path d="m15 7 .5-2"></path>
                                <path d="m19 8 1-2"></path>
                            </svg>
                        </button>

                    </div>

                </div>


                <!-- BUTTON -->

                <button
                    type="submit"
                    class="login-button"
                >
                    Masuk
                </button>

            </form>


            <!-- =========================
                 FOOTER
            ========================== -->

            <div class="login-footer">

                <p>
                    Belum memiliki akses?
                    <span>Hubungi administrator.</span>
                </p>

                <small>
                    © {{ date('Y') }} Layanan Pelaporan · RSUD PASAMAN BARAT
                </small>

            </div>

        </div>

    </div>

</div>


<!-- =========================
     PASSWORD TOGGLE
========================== -->

<script>

function togglePassword()
{
    const password = document.getElementById('password');
    const button = document.querySelector('.password-toggle');
    const isVisible = password.type === 'password';

    password.type = isVisible ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(isVisible));
    button.setAttribute('aria-label', isVisible ? 'Sembunyikan password' : 'Tampilkan password');
    button.querySelectorAll('[data-password-visible]').forEach((icon) => {
        const shouldShowIcon = icon.dataset.passwordVisible === String(isVisible);

        icon.hidden = false;
        icon.style.display = shouldShowIcon ? 'block' : 'none';
    });
}

</script>

</body>
</html>
