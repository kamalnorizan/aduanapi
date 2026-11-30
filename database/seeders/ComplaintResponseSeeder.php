<?php

namespace Database\Seeders;

use App\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ComplaintResponse;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class ComplaintResponseSeeder extends Seeder
{
    /**
     * The first response an admin gives to a complaint.
     *
     * @var list<string>
     */
    private const array Acknowledgements = [
        'Terima kasih atas aduan tuan/puan. Aduan ini telah diterima dan akan disemak oleh pegawai bertugas.',
        'Aduan tuan/puan telah direkodkan. Pihak kami akan membuat semakan awal dalam masa terdekat.',
        'Salam sejahtera. Aduan ini telah kami terima dan dipanjangkan kepada unit yang berkenaan.',
    ];

    /**
     * The follow-up messages written by the user who submitted the complaint.
     *
     * @var list<string>
     */
    private const array UserFollowUps = [
        'Terima kasih. Boleh saya tahu anggaran masa untuk tindakan diambil?',
        'Keadaan semakin teruk sejak semalam. Mohon tindakan segera.',
        'Saya boleh dihubungi sekiranya pegawai memerlukan maklumat lokasi yang lebih tepat.',
        'Jiran-jiran saya juga menghadapi masalah yang sama. Harap dapat diberi perhatian.',
        'Sudah beberapa hari berlalu, adakah terdapat sebarang perkembangan?',
    ];

    /**
     * The progress updates written by an admin.
     *
     * @var list<string>
     */
    private const array AdminUpdates = [
        'Pegawai kami telah membuat lawatan tapak dan mengesahkan aduan ini.',
        'Aduan ini telah diserahkan kepada kontraktor yang dilantik untuk tindakan lanjut.',
        'Kerja-kerja pembaikan dijadualkan bermula dalam minggu ini, tertakluk kepada keadaan cuaca.',
        'Pihak kami sedang menunggu bekalan alat ganti sebelum kerja pembaikan dapat dijalankan.',
        'Mohon maaf atas kelewatan. Aduan ini sedang diberi keutamaan oleh unit penyelenggaraan.',
    ];

    /**
     * The final admin response, keyed by the status of the complaint.
     *
     * @var array<string, list<string>>
     */
    private const array Closings = [
        ComplaintStatus::New->value => [
            'Aduan ini sedang menunggu giliran untuk diagihkan kepada pegawai penyiasat.',
            'Pihak kami akan memaklumkan tuan/puan sebaik sahaja pegawai ditugaskan untuk aduan ini.',
        ],
        ComplaintStatus::InProgress->value => [
            'Kerja-kerja pembaikan sedang dijalankan di lokasi dan dijangka siap dalam beberapa hari lagi.',
            'Tindakan sedang diambil. Pihak kami akan mengemas kini status aduan ini dari semasa ke semasa.',
        ],
        ComplaintStatus::Resolved->value => [
            'Kerja-kerja pembaikan telah selesai dijalankan. Aduan ini ditutup. Terima kasih atas keprihatinan tuan/puan.',
            'Masalah yang diadukan telah diselesaikan dan disahkan oleh pegawai kami. Aduan ini ditutup.',
        ],
    ];

    /**
     * Seed three to seven responses for every complaint that has none yet.
     *
     * Each thread opens with an admin acknowledgement, alternates between the complainant
     * and an admin, and closes with an admin response matching the status of the complaint.
     */
    public function run(): void
    {
        $admins = $this->admins();

        Complaint::query()
            ->doesntHave('responses')
            ->with('user')
            ->lazyById()
            ->each(function (Complaint $complaint) use ($admins): void {
                $total = fake()->numberBetween(3, 7);
                $respondedAt = $complaint->created_at->copy();

                for ($position = 1; $position <= $total; $position++) {
                    $isFromComplainant = $position > 1 && $position < $total && $position % 2 === 0;
                    $respondedAt = $respondedAt->copy()->addMinutes(fake()->numberBetween(60, 1440));

                    ComplaintResponse::factory()
                        ->for($complaint)
                        ->for($isFromComplainant ? $complaint->user : $admins->random())
                        ->create([
                            'message' => $this->message($complaint, $position, $total, $isFromComplainant),
                            'created_at' => $respondedAt,
                            'updated_at' => $respondedAt,
                        ]);
                }
            });
    }

    /**
     * Get the admins who write the responses, seeding the default accounts when there are none.
     *
     * @return Collection<int, User>
     */
    private function admins(): Collection
    {
        if (User::query()->where('role', UserRole::Admin)->doesntExist()) {
            $this->call(UserSeeder::class);
        }

        return User::query()->where('role', UserRole::Admin)->get();
    }

    /**
     * Pick the message for a response from its position in the thread.
     */
    private function message(Complaint $complaint, int $position, int $total, bool $isFromComplainant): string
    {
        return fake()->randomElement(match (true) {
            $position === 1 => self::Acknowledgements,
            $position === $total => self::Closings[$complaint->status] ?? self::AdminUpdates,
            $isFromComplainant => self::UserFollowUps,
            default => self::AdminUpdates,
        });
    }
}
