
<?php

header('Content-Type: application/json; charset=utf-8');

$openapi = [
    'openapi' => '3.0.3',

    'info' => [
        'title' => 'API Tiket Event',
        'description' => 'REST API untuk sistem penjualan dan pemesanan tiket event. API menyediakan autentikasi JWT, manajemen tiket, pemesanan, pengelolaan pengguna, log aktivitas, serta integrasi layanan cuaca.',
        'version' => '1.0.0',
        'contact' => [
            'name' => 'API Tiket Event'
        ]
    ],

    'servers' => [
        [
            'url' => 'http://localhost:8001',
            'description' => 'Local Development Server'
        ]
    ],

    'tags' => [
        ['name' => 'Umum', 'description' => 'Informasi API dan layanan umum'],
        ['name' => 'Autentikasi', 'description' => 'Registrasi, login, dan informasi akun'],
        ['name' => 'Pengguna', 'description' => 'Manajemen pengguna dan hak akses'],
        ['name' => 'Tiket', 'description' => 'Pengelolaan dan pencarian tiket event'],
        ['name' => 'Pemesanan', 'description' => 'Pemesanan, riwayat, status, dan QR tiket'],
        ['name' => 'Log', 'description' => 'Riwayat aktivitas API']
    ],

    'paths' => [

        '/' => [
            'get' => [
                'tags' => ['Umum'],
                'summary' => 'Memeriksa status API',
                'description' => 'Menampilkan informasi bahwa API sedang aktif.',
                'security' => [],
                'responses' => [
                    '200' => [
                        'description' => 'API aktif'
                    ]
                ]
            ]
        ],

        '/weather' => [
            'get' => [
                'tags' => ['Umum'],
                'summary' => 'Mengambil informasi cuaca',
                'description' => 'Mengambil informasi cuaca berdasarkan nama kota melalui layanan Open-Meteo.',
                'security' => [],
                'parameters' => [
                    [
                        'name' => 'city',
                        'in' => 'query',
                        'required' => true,
                        'description' => 'Nama kota yang ingin dicari informasi cuacanya.',
                        'schema' => [
                            'type' => 'string',
                            'example' => 'Semarang'
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Informasi cuaca berhasil diperoleh'
                    ],
                    '404' => [
                        'description' => 'Kota tidak ditemukan'
                    ],
                    '422' => [
                        'description' => 'Nama kota tidak valid atau kosong'
                    ],
                    '503' => [
                        'description' => 'Layanan cuaca tidak tersedia atau memberikan respons tidak valid'
                    ]
                ]
            ]
        ],

        '/login' => [
            'post' => [
                'tags' => ['Autentikasi'],
                'summary' => 'Login pengguna',
                'description' => 'Melakukan autentikasi pengguna dan menghasilkan JWT.',
                'security' => [],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/LoginRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Login berhasil dan token JWT diberikan'
                    ],
                    '401' => [
                        'description' => 'Username atau password salah'
                    ],
                    '422' => [
                        'description' => 'Data login tidak lengkap atau format JSON tidak valid'
                    ],
                    '429' => [
                        'description' => 'Terlalu banyak percobaan login'
                    ]
                ]
            ]
        ],

        '/auth/login' => [
            'post' => [
                'tags' => ['Autentikasi'],
                'summary' => 'Login melalui endpoint autentikasi',
                'description' => 'Endpoint alternatif untuk login pengguna. Fungsinya sama dengan POST /login.',
                'security' => [],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/LoginRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Login berhasil dan token JWT diberikan'
                    ],
                    '401' => [
                        'description' => 'Username atau password salah'
                    ],
                    '422' => [
                        'description' => 'Data login tidak lengkap atau format JSON tidak valid'
                    ],
                    '429' => [
                        'description' => 'Terlalu banyak percobaan login'
                    ]
                ]
            ]
        ],

        '/auth/register' => [
            'post' => [
                'tags' => ['Autentikasi'],
                'summary' => 'Registrasi pengguna',
                'description' => 'Mendaftarkan akun pengguna baru.',
                'security' => [],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/RegisterRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '201' => [
                        'description' => 'Registrasi berhasil'
                    ],
                    '409' => [
                        'description' => 'Username atau data akun sudah digunakan'
                    ],
                    '422' => [
                        'description' => 'Data registrasi tidak valid'
                    ]
                ]
            ]
        ],

        '/me' => [
            'get' => [
                'tags' => ['Autentikasi'],
                'summary' => 'Melihat profil pengguna yang login',
                'description' => 'Mengambil informasi akun berdasarkan JWT yang dikirim.',
                'responses' => [
                    '200' => [
                        'description' => 'Informasi pengguna berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ]
                ]
            ]
        ],

        '/auth/me' => [
            'get' => [
                'tags' => ['Autentikasi'],
                'summary' => 'Melihat profil pengguna melalui endpoint autentikasi',
                'description' => 'Endpoint alternatif untuk mengambil informasi pengguna yang sedang login.',
                'responses' => [
                    '200' => [
                        'description' => 'Informasi pengguna berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ]
                ]
            ]
        ],

        '/users' => [
            'get' => [
                'tags' => ['Pengguna'],
                'summary' => 'Menampilkan daftar pengguna',
                'description' => 'Menampilkan daftar pengguna dengan pagination dan pencarian. Hanya dapat diakses oleh admin.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Page'
                    ],
                    [
                        '$ref' => '#/components/parameters/Limit'
                    ],
                    [
                        'name' => 'q',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Kata kunci pencarian pengguna.',
                        'schema' => [
                            'type' => 'string'
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Daftar pengguna berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya admin yang dapat mengakses endpoint ini'
                    ]
                ]
            ]
        ],

        '/users/{id}/role' => [
            'patch' => [
                'tags' => ['Pengguna'],
                'summary' => 'Mengubah role pengguna',
                'description' => 'Mengubah hak akses pengguna menjadi admin, panitia, atau pembeli. Hanya dapat dilakukan oleh admin.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/RoleRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Role pengguna berhasil diperbarui'
                    ],
                    '400' => [
                        'description' => 'ID pengguna tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya admin yang dapat mengubah role'
                    ],
                    '404' => [
                        'description' => 'Pengguna tidak ditemukan'
                    ],
                    '409' => [
                        'description' => 'Admin tidak dapat mengubah role akunnya sendiri'
                    ],
                    '422' => [
                        'description' => 'Role tidak tersedia atau data tidak valid'
                    ]
                ]
            ]
        ],

        '/tiket' => [
            'get' => [
                'tags' => ['Tiket'],
                'summary' => 'Menampilkan daftar tiket event',
                'description' => 'Menampilkan daftar tiket dengan pagination, pencarian, pengurutan, dan filter berdasarkan parameter yang didukung.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Page'
                    ],
                    [
                        '$ref' => '#/components/parameters/Limit'
                    ],
                    [
                        'name' => 'q',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Kata kunci pencarian tiket.',
                        'schema' => [
                            'type' => 'string'
                        ]
                    ],
                    [
                        'name' => 'sort',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Kolom pengurutan data.',
                        'schema' => [
                            'type' => 'string',
                            'enum' => [
                                'id',
                                'nama_event',
                                'tanggal',
                                'harga',
                                'kuota'
                            ],
                            'default' => 'id'
                        ]
                    ],
                    [
                        'name' => 'order',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Urutan data.',
                        'schema' => [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'ASC'
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Daftar tiket berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '422' => [
                        'description' => 'Parameter pengurutan tidak valid'
                    ]
                ]
            ],

            'post' => [
                'tags' => ['Tiket'],
                'summary' => 'Menambahkan tiket event',
                'description' => 'Menambahkan tiket event baru. Hanya admin dan panitia yang dapat mengakses. Admin dapat mengisi panitia_id dengan ID pengguna ber-role panitia. Jika tidak diisi, panitia_id akan kosong. Panitia akan otomatis dikaitkan dengan akunnya sendiri.',
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/TiketRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '201' => [
                        'description' => 'Tiket berhasil ditambahkan'
                    ],
                    '400' => [
                        'description' => 'Format JSON tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Role pengguna tidak memiliki izin menambahkan tiket'
                    ],
                    '409' => [
                        'description' => 'Kode tiket sudah digunakan'
                    ],
                    '422' => [
                        'description' => 'Data tiket tidak valid atau panitia_id tidak sesuai'
                    ]
                ]
            ]
        ],

        '/tiket/{id}' => [
            'get' => [
                'tags' => ['Tiket'],
                'summary' => 'Melihat detail tiket',
                'description' => 'Mengambil informasi detail tiket berdasarkan ID.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Detail tiket berhasil diperoleh'
                    ],
                    '400' => [
                        'description' => 'ID tiket tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '404' => [
                        'description' => 'Tiket tidak ditemukan'
                    ]
                ]
            ],

            'put' => [
                'tags' => ['Tiket'],
                'summary' => 'Memperbarui tiket event',
                'description' => 'Memperbarui data tiket. Admin dapat mengubah tiket, sedangkan panitia hanya dapat mengubah tiket miliknya.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/TiketRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Tiket berhasil diperbarui'
                    ],
                    '400' => [
                        'description' => 'ID tiket atau format JSON tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Panitia tidak memiliki izin mengubah tiket milik panitia lain'
                    ],
                    '404' => [
                        'description' => 'Tiket tidak ditemukan'
                    ],
                    '409' => [
                        'description' => 'Kode tiket sudah digunakan'
                    ],
                    '422' => [
                        'description' => 'Data tiket tidak valid'
                    ]
                ]
            ],

            'delete' => [
                'tags' => ['Tiket'],
                'summary' => 'Menghapus tiket event',
                'description' => 'Menghapus tiket berdasarkan ID. Admin dapat menghapus tiket, sedangkan panitia hanya dapat menghapus tiket miliknya.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Tiket berhasil dihapus'
                    ],
                    '400' => [
                        'description' => 'ID tiket tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Panitia tidak memiliki izin menghapus tiket milik panitia lain'
                    ],
                    '404' => [
                        'description' => 'Tiket tidak ditemukan'
                    ]
                ]
            ]
        ],

        '/pemesanan' => [
            'get' => [
                'tags' => ['Pemesanan'],
                'summary' => 'Menampilkan daftar pemesanan',
                'description' => 'Menampilkan daftar pemesanan dengan pagination. Admin dapat melihat seluruh pemesanan, sedangkan pengguna lain hanya dapat melihat pemesanannya sendiri.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Page'
                    ],
                    [
                        '$ref' => '#/components/parameters/Limit'
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Daftar pemesanan berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ]
                ]
            ],

            'post' => [
                'tags' => ['Pemesanan'],
                'summary' => 'Membuat pemesanan tiket',
                'description' => 'Membuat pemesanan tiket baru. Hanya pengguna dengan role pembeli yang dapat melakukan pemesanan. Jumlah tiket yang dipesan adalah 1 sampai 10.',
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/PemesananRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '201' => [
                        'description' => 'Pemesanan berhasil dibuat'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya pembeli yang dapat melakukan pemesanan'
                    ],
                    '404' => [
                        'description' => 'Tiket tidak ditemukan'
                    ],
                    '409' => [
                        'description' => 'Kuota tiket tidak mencukupi'
                    ],
                    '422' => [
                        'description' => 'ID tiket atau jumlah tiket tidak valid'
                    ]
                ]
            ]
        ],

        '/pemesanan/{id}' => [
            'get' => [
                'tags' => ['Pemesanan'],
                'summary' => 'Melihat detail pemesanan',
                'description' => 'Mengambil detail pemesanan berdasarkan ID. Pengguna selain admin hanya dapat melihat pemesanan miliknya sendiri.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Detail pemesanan berhasil diperoleh'
                    ],
                    '400' => [
                        'description' => 'ID pemesanan tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Pengguna tidak memiliki izin melihat pemesanan tersebut'
                    ],
                    '404' => [
                        'description' => 'Pemesanan tidak ditemukan'
                    ]
                ]
            ]
        ],

        '/pemesanan/{id}/status' => [
            'put' => [
                'tags' => ['Pemesanan'],
                'summary' => 'Mengubah status pemesanan',
                'description' => 'Mengubah status pemesanan. Hanya admin yang dapat melakukan perubahan status. Status yang sudah dibatalkan atau selesai tidak dapat diubah kembali.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'requestBody' => [
                    'required' => true,
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                '$ref' => '#/components/schemas/StatusRequest'
                            ]
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Status pemesanan berhasil diperbarui'
                    ],
                    '400' => [
                        'description' => 'ID pemesanan tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya admin yang dapat mengubah status pemesanan'
                    ],
                    '404' => [
                        'description' => 'Pemesanan tidak ditemukan'
                    ],
                    '409' => [
                        'description' => 'Status sama atau pemesanan sudah berada pada status akhir'
                    ],
                    '422' => [
                        'description' => 'Status tidak tersedia atau data tidak valid'
                    ]
                ]
            ]
        ],

        '/pemesanan/{id}/qr' => [
            'get' => [
                'tags' => ['Pemesanan'],
                'summary' => 'Membuat QR Code pemesanan',
                'description' => 'Menghasilkan QR Code berdasarkan data pemesanan. Admin dan pemilik pemesanan dapat mengakses endpoint ini.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Id'
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'QR Code berhasil dibuat'
                    ],
                    '400' => [
                        'description' => 'ID pemesanan tidak valid'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Pengguna tidak memiliki izin melihat QR Code pemesanan tersebut'
                    ],
                    '404' => [
                        'description' => 'Pemesanan tidak ditemukan'
                    ],
                    '503' => [
                        'description' => 'Layanan QR Code tidak tersedia'
                    ]
                ]
            ]
        ],

        '/log' => [
            'get' => [
                'tags' => ['Log'],
                'summary' => 'Menampilkan log aktivitas API',
                'description' => 'Menampilkan catatan aktivitas API dengan pagination dan filter. Hanya dapat diakses oleh admin.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Page'
                    ],
                    [
                        '$ref' => '#/components/parameters/Limit'
                    ],
                    [
                        'name' => 'status',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Filter berdasarkan status HTTP.',
                        'schema' => [
                            'type' => 'integer'
                        ]
                    ],
                    [
                        'name' => 'username',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Filter berdasarkan username.',
                        'schema' => [
                            'type' => 'string'
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Log aktivitas berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya admin yang dapat melihat log'
                    ]
                ]
            ]
        ],

        '/logs' => [
            'get' => [
                'tags' => ['Log'],
                'summary' => 'Menampilkan log aktivitas API',
                'description' => 'Endpoint alternatif untuk melihat log aktivitas. Hanya dapat diakses oleh admin.',
                'parameters' => [
                    [
                        '$ref' => '#/components/parameters/Page'
                    ],
                    [
                        '$ref' => '#/components/parameters/Limit'
                    ],
                    [
                        'name' => 'status',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Filter berdasarkan status HTTP.',
                        'schema' => [
                            'type' => 'integer'
                        ]
                    ],
                    [
                        'name' => 'username',
                        'in' => 'query',
                        'required' => false,
                        'description' => 'Filter berdasarkan username.',
                        'schema' => [
                            'type' => 'string'
                        ]
                    ]
                ],
                'responses' => [
                    '200' => [
                        'description' => 'Log aktivitas berhasil diperoleh'
                    ],
                    '401' => [
                        'description' => 'Token tidak tersedia atau tidak valid'
                    ],
                    '403' => [
                        'description' => 'Hanya admin yang dapat melihat log'
                    ]
                ]
            ]
        ]
    ],

    'components' => [

        'securitySchemes' => [
            'BearerAuth' => [
                'type' => 'http',
                'scheme' => 'bearer',
                'bearerFormat' => 'JWT',
                'description' => 'Masukkan token JWT yang diperoleh setelah login.'
            ]
        ],

        'parameters' => [

            'Id' => [
                'name' => 'id',
                'in' => 'path',
                'required' => true,
                'description' => 'ID data.',
                'schema' => [
                    'type' => 'integer',
                    'minimum' => 1
                ]
            ],

            'Page' => [
                'name' => 'page',
                'in' => 'query',
                'required' => false,
                'description' => 'Nomor halaman.',
                'schema' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'default' => 1
                ]
            ],

            'Limit' => [
                'name' => 'limit',
                'in' => 'query',
                'required' => false,
                'description' => 'Jumlah data per halaman.',
                'schema' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'default' => 10
                ]
            ]
        ],

        'schemas' => [

            'LoginRequest' => [
                'type' => 'object',
                'required' => [
                    'username',
                    'password'
                ],
                'properties' => [
                    'username' => [
                        'type' => 'string',
                        'example' => 'admin'
                    ],
                    'password' => [
                        'type' => 'string',
                        'format' => 'password',
                        'example' => 'admin123'
                    ]
                ]
            ],

            'RegisterRequest' => [
                'type' => 'object',
                'required' => [
                    'username',
                    'password'
                ],
                'properties' => [
                    'username' => [
                        'type' => 'string',
                        'example' => 'pengguna_baru'
                    ],
                    'password' => [
                        'type' => 'string',
                        'format' => 'password',
                        'example' => 'password123'
                    ],
                    'nama' => [
                        'type' => 'string',
                        'example' => 'Pengguna Baru'
                    ],
                    'email' => [
                        'type' => 'string',
                        'format' => 'email',
                        'example' => 'pengguna@email.com'
                    ]
                ]
            ],

            'TiketRequest' => [
                'type' => 'object',
                'required' => [
                    'kode_tiket',
                    'nama_event',
                    'kategori',
                    'tanggal',
                    'lokasi',
                    'harga',
                    'kuota'
                ],
                'properties' => [
                    'kode_tiket' => [
                        'type' => 'string',
                        'example' => 'EVT010'
                    ],
                    'nama_event' => [
                        'type' => 'string',
                        'example' => 'Seminar Teknologi Nasional'
                    ],
                    'kategori' => [
                        'type' => 'string',
                        'example' => 'Seminar'
                    ],
                    'tanggal' => [
                        'type' => 'string',
                        'example' => '2027-01-15'
                    ],
                    'lokasi' => [
                        'type' => 'string',
                        'example' => 'Semarang'
                    ],
                    'harga' => [
                        'type' => 'number',
                        'format' => 'float',
                        'example' => 75000
                    ],
                    'kuota' => [
                        'type' => 'integer',
                        'example' => 100
                    ],
                    'deskripsi' => [
                        'type' => 'string',
                        'maxLength' => 2000,
                        'example' => 'Seminar mengenai perkembangan teknologi informasi.'
                    ],
                    'panitia_id' => [
                        'type' => 'integer',
                        'description' => 'ID pengguna dengan role panitia. Opsional untuk admin. Panitia akan otomatis menggunakan ID akunnya sendiri.',
                        'example' => 2
                    ]
                ]
            ],

            'PemesananRequest' => [
                'type' => 'object',
                'required' => [
                    'tiket_id',
                    'jumlah'
                ],
                'properties' => [
                    'tiket_id' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'example' => 1
                    ],
                    'jumlah' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 10,
                        'example' => 2
                    ]
                ]
            ],

            'StatusRequest' => [
                'type' => 'object',
                'required' => [
                    'status'
                ],
                'properties' => [
                    'status' => [
                        'type' => 'string',
                        'example' => 'selesai',
                        'description' => 'Status pemesanan yang didukung oleh backend.'
                    ]
                ]
            ],

            'RoleRequest' => [
                'type' => 'object',
                'required' => [
                    'role'
                ],
                'properties' => [
                    'role' => [
                        'type' => 'string',
                        'enum' => [
                            'admin',
                            'panitia',
                            'pembeli'
                        ],
                        'example' => 'panitia'
                    ]
                ]
            ]
        ]
    ],

    'security' => [
        [
            'BearerAuth' => []
        ]
    ]
];

echo json_encode(
    $openapi,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
