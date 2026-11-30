<?php

namespace Database\Seeders;

use App\ComplaintStatus;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ComplaintSeeder extends Seeder
{
    /**
     * The number of complaints created on each run.
     */
    private const int Total = 150;

    /**
     * The sample issues, keyed by the category name used in CategorySeeder.
     * The ":kawasan" placeholder is replaced with the area of the complaint.
     *
     * @var array<string, list<array{title: string, description: string}>>
     */
    private const array Issues = [
        'Jalan Raya' => [
            ['title' => 'Jalan berlubang di :kawasan', 'description' => 'Terdapat beberapa lubang besar di atas jalan utama :kawasan. Keadaan ini membahayakan penunggang motosikal terutamanya pada waktu malam dan ketika hujan.'],
            ['title' => 'Permukaan jalan tidak rata di :kawasan', 'description' => 'Permukaan jalan di :kawasan beralun dan tidak rata selepas kerja-kerja korekan paip. Mohon pihak berkenaan menurap semula jalan ini.'],
            ['title' => 'Bonggol jalan tiada cat penanda di :kawasan', 'description' => 'Bonggol jalan di :kawasan tidak bercat dan sukar dilihat. Sudah beberapa kenderaan hampir terbabas kerana tidak menyedarinya.'],
            ['title' => 'Bahu jalan runtuh di :kawasan', 'description' => 'Bahu jalan di :kawasan mula runtuh akibat hakisan selepas hujan lebat minggu lalu. Dikhuatiri akan merebak ke laluan kenderaan.'],
        ],
        'Lampu Jalan' => [
            ['title' => 'Lampu jalan tidak menyala di :kawasan', 'description' => 'Tiga batang lampu jalan di :kawasan tidak menyala sejak dua minggu lalu. Kawasan menjadi gelap dan tidak selamat untuk pejalan kaki.'],
            ['title' => 'Lampu jalan berkelip-kelip di :kawasan', 'description' => 'Lampu jalan berhampiran simpang :kawasan berkelip-kelip sepanjang malam dan mengganggu penduduk yang tinggal berdekatan.'],
            ['title' => 'Tiang lampu condong di :kawasan', 'description' => 'Sebatang tiang lampu di :kawasan condong selepas dilanggar kenderaan. Tiang tersebut berisiko tumbang ke atas jalan.'],
            ['title' => 'Lampu jalan menyala siang hari di :kawasan', 'description' => 'Lampu jalan di sepanjang :kawasan menyala sepanjang hari. Mohon diperiksa bagi mengelakkan pembaziran tenaga elektrik.'],
        ],
        'Sampah dan Kebersihan' => [
            ['title' => 'Sampah tidak dikutip di :kawasan', 'description' => 'Sampah di :kawasan sudah seminggu tidak dikutip. Tong sampah melimpah dan mengeluarkan bau busuk serta menarik anjing liar.'],
            ['title' => 'Pembuangan sampah haram di :kawasan', 'description' => 'Terdapat longgokan sampah haram termasuk sisa binaan dan perabot lama di tanah kosong :kawasan. Mohon tindakan pembersihan dan penguatkuasaan.'],
            ['title' => 'Tong sampah awam rosak di :kawasan', 'description' => 'Tong sampah awam di :kawasan pecah dan penutupnya hilang. Sampah bertaburan apabila ditiup angin.'],
            ['title' => 'Rumput panjang tidak dipotong di :kawasan', 'description' => 'Rumput di kawasan lapang :kawasan sudah panjang melebihi paras lutut dan dikhuatiri menjadi sarang ular serta nyamuk aedes.'],
        ],
        'Longkang dan Parit' => [
            ['title' => 'Longkang tersumbat di :kawasan', 'description' => 'Longkang di :kawasan tersumbat dengan sampah dan daun kering. Air bertakung dan menjadi tempat pembiakan nyamuk.'],
            ['title' => 'Penutup longkang hilang di :kawasan', 'description' => 'Beberapa penutup longkang besi di :kawasan telah hilang. Keadaan ini berbahaya kepada pejalan kaki dan kanak-kanak.'],
            ['title' => 'Air longkang melimpah di :kawasan', 'description' => 'Setiap kali hujan lebat, air longkang di :kawasan melimpah ke atas jalan dan masuk ke halaman rumah penduduk.'],
            ['title' => 'Dinding parit pecah di :kawasan', 'description' => 'Dinding konkrit parit besar di :kawasan pecah dan tanah di tepinya mula mendap. Mohon pembaikan segera sebelum musim tengkujuh.'],
        ],
        'Bekalan Air' => [
            ['title' => 'Paip bocor di :kawasan', 'description' => 'Terdapat paip utama yang bocor di tepi jalan :kawasan. Air mengalir tanpa henti sejak tiga hari lalu dan membazir.'],
            ['title' => 'Gangguan bekalan air di :kawasan', 'description' => 'Bekalan air di :kawasan terputus sejak semalam tanpa sebarang notis. Penduduk terpaksa mendapatkan air dari kawasan berdekatan.'],
            ['title' => 'Tekanan air rendah di :kawasan', 'description' => 'Tekanan air di :kawasan sangat rendah terutamanya pada waktu pagi dan petang. Air tidak sampai ke tingkat atas rumah.'],
            ['title' => 'Air paip keruh di :kawasan', 'description' => 'Air paip di :kawasan berwarna kekuningan dan berbau sejak beberapa hari lalu. Mohon siasatan terhadap kualiti air.'],
        ],
        'Kemudahan Awam' => [
            ['title' => 'Alat permainan rosak di taman :kawasan', 'description' => 'Buaian dan gelongsor di taman permainan :kawasan telah rosak dan berkarat. Ia berbahaya untuk digunakan oleh kanak-kanak.'],
            ['title' => 'Tandas awam rosak di :kawasan', 'description' => 'Tandas awam di :kawasan tidak dapat digunakan kerana paip tersumbat dan pintu rosak. Keadaan juga sangat kotor.'],
            ['title' => 'Bumbung perhentian bas bocor di :kawasan', 'description' => 'Bumbung perhentian bas di :kawasan bocor dan sebahagian kerusinya telah patah. Pengguna tidak dapat berteduh ketika hujan.'],
            ['title' => 'Gelanggang serbaguna rosak di :kawasan', 'description' => 'Lantai gelanggang serbaguna di :kawasan retak dan lampu limpahnya tidak berfungsi. Penduduk tidak dapat beriadah pada waktu malam.'],
        ],
        'Lain-lain' => [
            ['title' => 'Anjing liar berkeliaran di :kawasan', 'description' => 'Sekumpulan anjing liar berkeliaran di :kawasan dan mengejar penunggang motosikal serta kanak-kanak yang pulang dari sekolah.'],
            ['title' => 'Pokok tumbang menghalang laluan di :kawasan', 'description' => 'Sebatang pokok besar tumbang selepas ribut dan menghalang sebahagian laluan di :kawasan. Mohon dialihkan dengan segera.'],
            ['title' => 'Papan tanda jalan hilang di :kawasan', 'description' => 'Papan tanda nama jalan di simpang :kawasan telah hilang dan menyukarkan pelawat serta penghantar barang mencari alamat.'],
            ['title' => 'Kenderaan terbiar di :kawasan', 'description' => 'Sebuah kereta terbiar telah ditinggalkan di tepi jalan :kawasan selama berbulan-bulan dan menghalang tempat letak kenderaan penduduk.'],
        ],
    ];

    /**
     * The areas a complaint can be reported in.
     *
     * @var list<string>
     */
    private const array Areas = [
        'Taman Seri Mawar',
        'Taman Desa Jaya',
        'Taman Bukit Indah',
        'Taman Sri Kenanga',
        'Taman Permata',
        'Kampung Baru',
        'Kampung Sungai Tiram',
        'Kampung Parit Haji Salleh',
        'Bandar Baru Seri Alam',
        'Bandar Putra',
        'Jalan Dato Onn',
        'Jalan Tun Razak',
        'Jalan Merdeka',
        'Pusat Bandar',
        'Kawasan Perindustrian Ringan',
    ];

    /**
     * Seed complaints submitted by the regular users across the existing categories.
     *
     * The complaints are spread over the regular users and categories that already exist.
     * The sample users or the categories are seeded first only when there are none.
     */
    public function run(): void
    {
        if (User::query()->where('role', UserRole::User)->doesntExist()) {
            $this->call(SampleUserSeeder::class);
        }

        if (Category::query()->doesntExist()) {
            $this->call(CategorySeeder::class);
        }

        $users = User::query()->where('role', UserRole::User)->get();
        $categories = Category::all();

        for ($count = 0; $count < self::Total; $count++) {
            $category = $categories->random();
            $issue = fake()->randomElement(self::Issues[$category->name] ?? self::Issues['Lain-lain']);
            $area = fake()->randomElement(self::Areas);
            $submittedAt = Carbon::instance(fake()->dateTimeBetween('-90 days', '-8 days'));

            Complaint::factory()
                ->for($users->random())
                ->for($category)
                ->create([
                    'title' => str_replace(':kawasan', $area, $issue['title']),
                    'description' => str_replace(':kawasan', $area, $issue['description']),
                    'location' => fake()->boolean(85) ? 'Lorong '.fake()->numberBetween(1, 12).', '.$area : null,
                    'status' => fake()->randomElement(ComplaintStatus::cases()),
                    'created_at' => $submittedAt,
                    'updated_at' => $submittedAt,
                ]);
        }
    }
}
