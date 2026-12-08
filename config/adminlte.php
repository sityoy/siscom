<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'SIS.COM — Sityoy IT Solutions',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => false,
    'use_full_favicon' => true,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>SIS.</b>COM',
    'logo_img' => 'vendor/adminlte/dist/img/siscom1.png',
    'logo_img_class' => 'brand-image img-circle elevation-3',

    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'Admin Logo',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/siscom1.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 240,
            'height' => 240,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration. Currently, two
    | modes are supported: 'fullscreen' for a fullscreen preloader animation
    | and 'cwrapper' to attach the preloader animation into the content-wrapper
    | element and avoid overlapping it with the sidebars and the top navbar.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */


    'preloader' => [
        'enabled' => false,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'vendor/adminlte/dist/img/siscombg2.png',
            'alt' => 'AdminLTE Preloader Image',
            'effect' => 'animation__shake',
            'width' => 'auto',
            'height' => 'auto',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => true,
    'layout_fixed_navbar' => true,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',



    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => 'admin/dashboard',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Asset Bundling option for the admin panel.
    | Currently, the next modes are supported: 'mix', 'vite' and 'vite_js_only'.
    | When using 'vite_js_only', it's expected that your CSS is imported using
    | JavaScript. Typically, in your application's 'resources/js/app.js' file.
    | If you are not using any of these, leave it as 'false'.
    |
    | For detailed instructions you can look the asset bundling section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [

    /*
    |--------------------------------------------------------------------------
    | NAVBAR
    |--------------------------------------------------------------------------
    */

    [
        'type' => 'fullscreen-widget',
        'topnav_right' => true,
    ],


    /*
    |--------------------------------------------------------------------------
    | ADMIN PANEL
    |--------------------------------------------------------------------------
    */

    [
        'header' => 'MANAJEMEN UTAMA',
        'can'   => 'admin_panel',
    ],

    [
        'text' => 'Dashboard',
        'url'  => 'admin/dashboard',
        'icon' => 'fas fa-chart-line',
        'can'   => 'admin_panel',
    ],

    [
        'text' => 'Pengguna',
        'url'  => 'admin/users',
        'icon' => 'fas fa-users',
        'can'   => 'super_admin',
    ],

    [
        'text' => 'Client',
        'url'  => 'admin/clients',
        'icon' => 'fas fa-user-tie',
        'can'   => 'super_admin',
    ],

    [
        'text' => 'Pendaftaran Sekolah',
        'url'  => 'admin/pendaftaran-sekolah',
        'icon' => 'fas fa-school',
        'can'  => 'super_admin',
    ],

    [
        'text' => 'Project',
        'url'  => 'admin/projects',
        'icon' => 'fas fa-project-diagram',
        'can'   => 'super_admin',
    ],

    [
        'header' => 'INVOICE & TAGIHAN',
        'can'    => 'super_admin',
    ],

    [
        'text' => 'Invoice',
        'icon' => 'fas fa-file-invoice',
        'can'   => 'super_admin',
        'submenu' => [
            [
                'text' => 'Semua Invoice',
                'url'  => 'admin/invoices',
                'icon' => 'fas fa-list',
            ],
            [
                'text' => 'Invoice Umum',
                'url'  => 'admin/invoices?type=general',
                'icon' => 'fas fa-boxes',
            ],
            [
                'text' => 'Invoice Jasa / Sewa',
                'url'  => 'admin/invoices?type=project',
                'icon' => 'fas fa-concierge-bell',
            ],
            [
                'text' => 'Invoice SPJ / Rekanan',
                'url'  => 'admin/invoices?type=spj',
                'icon' => 'fas fa-file-contract',
            ],
            [
                'text' => 'Perpanjangan Paket',
                'url'  => 'admin/invoices?type=renewal',
                'icon' => 'fas fa-sync-alt',
            ],
        ],
    ],

    [
        'text' => 'MoU Kerja Sama',
        'route' => 'agreements.index',
        'active' => ['admin/mou*', 'admin/invoices/*/mou'],
        'icon' => 'fas fa-handshake',
        'can' => 'super_admin',
    ],

    [
        'header' => 'REKANAN & SPJ',
        'can'    => 'admin_panel',
    ],

    [
        'text' => 'Rekanan & SPJ',
        'icon' => 'fas fa-handshake',
        'can'  => 'admin_panel',
        'submenu' => [
            [
                'text' => 'Dashboard Dokumen',
                'url'  => 'admin/procurement-documents',
                'icon' => 'fas fa-chart-pie',
            ],
            [
                'text' => 'SPJ Dikerjakan SIS.COM',
                'url'  => 'admin/procurement-packages?mode=direct',
                'icon' => 'fas fa-building',
            ],
            [
                'text' => 'SPJ Rekanan / Vendor',
                'url'  => 'admin/procurement-packages?mode=third_party',
                'icon' => 'fas fa-user-friends',
            ],
            [
                'text' => 'Dokumen Pajak & PP 55',
                'url'  => 'admin/procurement-tax-documents',
                'icon' => 'fas fa-shield-alt',
            ],
            [
                'text' => 'Dokumen per Jenis',
                'icon' => 'fas fa-folder-open',
                'submenu' => [
                    [
                        'text' => 'Surat Penawaran',
                        'url'  => 'admin/procurement-documents/type/quotation',
                        'icon' => 'fas fa-file-invoice-dollar',
                    ],
                    [
                        'text' => 'BA Negosiasi',
                        'url'  => 'admin/procurement-documents/type/negotiation_minutes',
                        'icon' => 'fas fa-comments-dollar',
                    ],
                    [
                        'text' => 'Surat Pesanan / SPK',
                        'url'  => 'admin/procurement-documents/type/purchase_order',
                        'icon' => 'fas fa-file-signature',
                    ],
                    [
                        'text' => 'Surat Perintah Tugas',
                        'url'  => 'admin/procurement-documents/type/work_order',
                        'icon' => 'fas fa-tasks',
                    ],
                    [
                        'text' => 'Laporan Pekerjaan',
                        'url'  => 'admin/procurement-documents/type/work_report',
                        'icon' => 'fas fa-clipboard-check',
                    ],
                    [
                        'text' => 'Surat Jalan',
                        'url'  => 'admin/procurement-documents/type/delivery_note',
                        'icon' => 'fas fa-truck',
                    ],
                    [
                        'text' => 'BAST',
                        'url'  => 'admin/procurement-documents/type/handover',
                        'icon' => 'fas fa-people-carry',
                    ],
                    [
                        'text' => 'Permohonan Pembayaran',
                        'url'  => 'admin/procurement-documents/type/payment_request',
                        'icon' => 'fas fa-money-check-alt',
                    ],
                    [
                        'text' => 'Kwitansi',
                        'url'  => 'admin/procurement-documents/type/receipt',
                        'icon' => 'fas fa-receipt',
                    ],
                ],
            ],
        ],
    ],

    [
        'text' => 'Pembayaran',
        'url'  => 'admin/payments',
        'icon' => 'fas fa-wallet',
        'can'   => 'super_admin',
    ],

    [
        'text' => 'Modal Usaha',
        'route' => 'capital.index',
        'active' => ['admin/modal-usaha*'],
        'icon' => 'fas fa-coins',
        'can' => 'super_admin',
    ],

    [
        'text' => 'Tiket Dukungan',
        'url'  => 'admin/tickets',
        'icon' => 'fas fa-headset',
        'can'   => 'admin_panel',
    ],

    [
        'text' => 'Notifikasi',
        'url'  => 'admin/notifications',
        'icon' => 'fas fa-bell',
        // 'label' => $adminNotificationCount ?? 0,
        // 'label_color' => 'danger',

        'can' => 'admin_panel',
    ],

    // [
    //     'header' => 'SETTINGS',
    //     'can'   => 'super_admin',
    // ],

    [
        'text' => 'Pengaturan Perusahaan',
        'url'  => 'admin/settings',
        'icon' => 'fas fa-cogs',
        'can'   => 'admin_panel',
    ],

    /*
    |--------------------------------------------------------------------------
    | ACCOUNT
    |--------------------------------------------------------------------------
    */

    [
        'header' => 'AKUN',
        'can'   => 'admin_panel',
    ],

    [
        'text' => 'Keluar',
        'url'  => 'logout',
        'method' => 'post',
        'icon' => 'fas fa-sign-out-alt',
        'can'   => 'admin_panel',
    ],


    /*
    |--------------------------------------------------------------------------
    | CLIENT PANEL
    |--------------------------------------------------------------------------
    */


    [
        'header' => 'PORTAL CLIENT',
        'can' => 'client',
    ],

    [
        'text' => 'Dashboard',
        'url'  => 'client/dashboard',
        'icon' => 'fas fa-home',

        'can' => 'client',
    ],

    [
        'text' => 'Project Saya',
        'url'  => 'client/projects',
        'icon' => 'fas fa-folder-open',

        'can' => 'client',
    ],

    [
        'text' => 'Invoice Saya',
        'url'  => 'client/invoices',
        'icon' => 'fas fa-file-invoice',

        'can' => 'client',
    ],

    [
        'text' => 'MoU Kerja Sama',
        'route' => 'client.agreements.index',
        'active' => ['client/mou*'],
        'icon' => 'fas fa-handshake',
        'can' => 'client',
    ],

    [
        'text' => 'Dokumen Rekanan',
        'url'  => 'client/procurement-documents',
        'icon' => 'fas fa-file-contract',
        'can' => 'client',
    ],

    [
        'text' => 'Pembayaran',
        'url'  => 'client/payments',
        'icon' => 'fas fa-credit-card',

        'can' => 'client',
    ],

    [
        'text' => 'Tiket Dukungan',
        'url'  => 'client/tickets',
        'icon' => 'fas fa-comments',

        'can' => 'client',
    ],

    [
        'text' => 'Notifikasi',
        'url'  => 'client/notifications',
        'icon' => 'fas fa-bell',
        // 'label' => $clientNotificationCount ?? 0,
        // 'label_color' => 'danger',

        'can' => 'client',
    ],

    [
        'text' => 'Profile Saya',
        'url'  => 'client/profile',
        'icon' => 'fas fa-user-circle',

        'can' => 'client',
    ],
    /*
    |--------------------------------------------------------------------------
    | ACCOUNT
    |--------------------------------------------------------------------------
    */

    [
        'header' => 'AKUN',

        'can' => 'client',
    ],

    [
        'text' => 'Keluar',
        'url'  => 'logout',
        'method' => 'post',
        'icon' => 'fas fa-sign-out-alt',
        'can'   => 'client',
    ],

],

    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
