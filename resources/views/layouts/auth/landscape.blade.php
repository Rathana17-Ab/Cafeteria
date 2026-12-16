<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <link rel="preload" as="image" href="{{ asset('images/login-cafeteria.jpg') }}" />
        <style>
            [x-cloak] {
                display: none !important;
            }

            :root {
                interpolate-size: allow-keywords;
            }

            .auth-stage {
                container-type: inline-size;
            }

            .auth-card-slider {
                color-scheme: light;
                color-scheme: only light;
                min-height: 580px;
                block-size: auto;
                transform: translate3d(0, 0, 0);
                background: linear-gradient(165deg, rgba(255, 255, 255, 0.58) 0%, rgba(244, 243, 240, 0.42) 45%, rgba(42, 46, 48, 0.34) 100%);
                backdrop-filter: blur(22px) saturate(125%);
                -webkit-backdrop-filter: blur(22px) saturate(125%);
                border: 1px solid rgba(255, 255, 255, 0.48);
                box-shadow: 0 24px 64px rgba(15, 20, 22, 0.24), inset 0 1px 0 rgba(255, 255, 255, 0.55);
            }

            .auth-card-slider input:is(:autofill, :-webkit-autofill) {
                box-shadow:
                    inset 0 0 0 2px rgba(25, 55, 56, 0.35),
                    inset 0 0 0 100vmax #ffffff;
                -webkit-text-fill-color: #0f172a;
                caret-color: #0f172a;
            }

            .auth-card-slider input:is(:autofill, :-webkit-autofill):focus-visible {
                box-shadow:
                    inset 0 0 0 2px rgba(24, 56, 57, 0.55),
                    inset 0 0 0 100vmax #ffffff;
            }

            @media (min-width: 640px) {
                .auth-card-slider {
                    min-height: 660px;
                }
            }

            .auth-card-slider.is-forgot {
                min-height: 0;
                background: linear-gradient(160deg, rgba(255, 255, 255, 0.74) 0%, rgba(245, 246, 248, 0.58) 100%);
            }

            @media (prefers-reduced-motion: no-preference) {
                .auth-card-slider.is-animated {
                    transition:
                        transform 650ms cubic-bezier(0.22, 1, 0.36, 1),
                        min-height 450ms cubic-bezier(0.22, 1, 0.36, 1),
                        block-size 450ms cubic-bezier(0.22, 1, 0.36, 1),
                        background 400ms ease;
                }
            }

            @media (min-width: 768px) {
                .auth-card-slider.is-forgot {
                    transform: translate3d(calc(50cqw - 50%), 0, 0);
                }

                .auth-card-slider.is-register {
                    transform: translate3d(calc(100cqw - 100%), 0, 0);
                }

                @supports not (width: 1cqw) {
                    .auth-card-slider.is-forgot {
                        transform: none;
                        margin-inline: auto;
                    }

                    .auth-card-slider.is-register {
                        transform: none;
                        margin-left: auto;
                    }
                }
            }

            .auth-panel {
                position: relative;
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }

            .auth-panel.is-inactive {
                position: absolute;
                inset: 0;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
            }

            @media (prefers-reduced-motion: no-preference) {
                .auth-card-slider.is-animated .auth-panel {
                    transition:
                        opacity 300ms cubic-bezier(0.22, 1, 0.36, 1) 120ms,
                        transform 340ms cubic-bezier(0.22, 1, 0.36, 1) 120ms,
                        visibility 0s linear 0s;
                }

                .auth-card-slider.is-animated .auth-panel.is-inactive {
                    transform: translate3d(0, 8px, 0);
                    transition:
                        opacity 180ms ease-out 0s,
                        transform 180ms ease-out 0s,
                        visibility 0s linear 180ms;
                }
            }
        </style>
    </head>
    <body class="min-h-screen bg-[#D6CFC5] text-slate-900 antialiased overflow-x-hidden">
        <div
            class="relative min-h-screen w-full flex items-center px-4 py-8 sm:px-10 md:px-14 lg:px-16 bg-cover bg-center bg-no-repeat"
            style="background-image: url('{{ asset('images/login-cafeteria.jpg') }}');"
        >
            <div class="auth-stage w-full flex justify-center md:block">
                {{ $slot }}
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
