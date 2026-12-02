<?php
namespace Database\Seeders;

use App\Enums\AppointmentStatus as S;
use App\Enums\ClaimStatus as C;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\InsuranceClaim;
use App\Models\InsuranceCompany;
use App\Models\Invoice;
use App\Models\LabRequest;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Vital;
use App\Services\BillingService;
use App\Services\CatalogService;
use App\Services\ClaimService;
use App\Services\LabService;
use App\Services\PrescriptionService;
use App\Services\SettingsService;
use App\Services\TreasuryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Demo dataset: at least 10 consistent records in every DocDesk module.
 *   php artisan db:seed --class=DemoDataSeeder
 * Runs once (skips if the demo branch already exists). Financial data is produced through the real services,
 * so invoices, insurance claims, commissions, treasury shifts and the audit log all reconcile.
 */
class DemoDataSeeder extends Seeder
{
    private string $pwd;

    public function run(): void
    {
        if (Branch::query()->where('name_en', 'Tanta Main Branch')->exists()) {
            $this->command?->warn('Demo data already present - skipped.');

            return;
        }
        $this->pwd = env('SEED_PASSWORD', 'Clinic@12345');

        DB::transaction(function () {
            $branches = $this->branches();
            $main = $branches->first();
            $staff = $this->staff($main);
            $doctors = $this->doctors($main);
            $this->catalogue($main);
            $insurers = $this->insurers();
            $patients = $this->patients($insurers);
            $this->stock($main);
            app(SettingsService::class)->save([
                'center_name' => 'مركز DocDesk الطبي', 'center_phone' => '040 333 0000', 'center_address' => 'طنطا - شارع البحر - برج الأطباء',
                'currency' => 'EGP', 'consultation_fee' => '300', 'follow_up_fee' => '100', 'follow_up_days' => '14',
                'rx_footer' => 'مع تمنياتنا بالشفاء العاجل - يرجى الالتزام بمواعيد الدواء', 'invoice_footer' => 'شكراً لثقتكم - الفواتير غير قابلة للاسترداد بعد 7 أيام',
            ]);
            Cache::flush();

            $this->history($main, $doctors, $patients, $staff);
            $this->today($main, $doctors, $patients, $staff);
            $this->serviceInvoices($main, $patients, $staff);
            $this->claims();
            $this->clinicalExtras($doctors, $patients, $staff);
            $this->attachments($patients, $staff);
        });

        app(CatalogService::class)->flush();
        Cache::flush();
        $this->command?->info('DocDesk demo data seeded.');
    }

    // ------------------------------------------------------------------ reference data
    private function branches()
    {
        $rows = [['فرع طنطا الرئيسي', 'Tanta Main Branch', '0403330000'], ['فرع المحلة', 'El-Mahalla Branch', '0402220000'], ['فرع القاهرة - مدينة نصر', 'Cairo - Nasr City', '0222220000'],
            ['فرع الإسكندرية', 'Alexandria Branch', '0333330000'], ['فرع المنصورة', 'Mansoura Branch', '0502220000'], ['فرع الزقازيق', 'Zagazig Branch', '0552220000'],
            ['فرع شبين الكوم', 'Shebin El-Kom Branch', '0482220000'], ['فرع كفر الشيخ', 'Kafr El-Sheikh Branch', '0472220000'], ['فرع دمنهور', 'Damanhour Branch', '0452220000'], ['فرع بنها', 'Banha Branch', '0132220000']];

        return collect($rows)->map(fn ($r) => Branch::create(['name_ar' => $r[0], 'name_en' => $r[1], 'phone' => $r[2]]));
    }

    private function staff(Branch $b): array
    {
        User::query()->where('role', Role::SuperAdmin->value)->whereNull('branch_id')->update(['branch_id' => $b->id]);
        $mk = fn ($name, $email, Role $role) => User::create(['name' => $name, 'email' => $email, 'password' => $this->pwd, 'role' => $role->value, 'branch_id' => $b->id, 'is_active' => true,
            'phone' => '0100'.random_int(1000000, 9999999)]);

        return [
            'manager' => $mk('أ. سامح الدسوقي', 'manager@clinic.test', Role::Manager),
            'reception' => $mk('سارة محمود - استقبال', 'reception@clinic.test', Role::Reception),
            'reception2' => $mk('منة الله عادل - استقبال', 'reception2@clinic.test', Role::Reception),
            'nurse' => $mk('ممرض أحمد فوزي', 'nurse@clinic.test', Role::Nurse),
            'nurse2' => $mk('ممرضة هبة سعيد', 'nurse2@clinic.test', Role::Nurse),
            'nurse3' => $mk('ممرضة إيمان علي', 'nurse3@clinic.test', Role::Nurse),
            'pharmacist' => $mk('د. صيدلي محمود رشاد', 'pharmacist@clinic.test', Role::Pharmacist),
            'accountant' => $mk('محاسب خالد نبيل', 'accountant@clinic.test', Role::Accountant),
            'accountant2' => $mk('محاسبة رحاب يوسف', 'accountant2@clinic.test', Role::Accountant),
            'manager2' => $mk('م. طارق حلمي', 'ops@clinic.test', Role::Manager),
        ];
    }

    private function doctors(Branch $b)
    {
        $rows = [
            ['الباطنة', 'Internal Medicine', 'باطنة وقلب', 'Internal Medicine & Cardiology', 'د. هاني عبد الله', 350, 35],
            ['الأطفال', 'Pediatrics', 'أطفال وحديثي الولادة', 'Pediatrics & Neonatology', 'د. منى السيد', 300, 30],
            ['الجلدية', 'Dermatology', 'جلدية وليزر', 'Dermatology & Laser', 'د. طارق فؤاد', 400, 40],
            ['العظام', 'Orthopedics', 'عظام ومفاصل', 'Orthopedics', 'د. أيمن الشافعي', 400, 35],
            ['النساء والتوليد', 'Obstetrics & Gynecology', 'نساء وتوليد', 'Obstetrics & Gynecology', 'د. رانيا كمال', 350, 35],
            ['الأنف والأذن', 'ENT', 'أنف وأذن وحنجرة', 'Ear, Nose & Throat', 'د. شريف منصور', 300, 30],
            ['العيون', 'Ophthalmology', 'رمد وجراحة عيون', 'Ophthalmology', 'د. نهى عبد العزيز', 350, 30],
            ['الأسنان', 'Dentistry', 'طب وجراحة الفم والأسنان', 'Dentistry', 'د. وليد سمير', 250, 40],
            ['المسالك', 'Urology', 'مسالك بولية', 'Urology', 'د. حسام عز الدين', 400, 35],
            ['المخ والأعصاب', 'Neurology', 'مخ وأعصاب', 'Neurology', 'د. دينا فاروق', 450, 35],
        ];

        return collect($rows)->map(function ($r, $i) use ($b) {
            $clinic = Clinic::create(['branch_id' => $b->id, 'name_ar' => 'عيادة '.$r[0], 'name_en' => $r[1].' Clinic']);
            $sp = Specialty::create(['name_ar' => $r[2], 'name_en' => $r[3]]);
            $u = User::create(['name' => $r[4], 'email' => 'doctor'.($i + 1).'@clinic.test', 'password' => $this->pwd, 'role' => Role::Doctor->value, 'branch_id' => $b->id, 'is_active' => true]);

            return Doctor::create([
                'user_id' => $u->id, 'clinic_id' => $clinic->id, 'specialty_id' => $sp->id, 'specialty_ar' => $r[2], 'specialty_en' => $r[3],
                'slot_minutes' => [20, 15, 20, 30, 20, 15, 20, 30, 20, 30][$i], 'commission_rate' => $r[6],
                'consultation_fee' => $r[5], 'follow_up_fee' => $i % 3 === 0 ? 0 : 100, 'follow_up_days' => 14,
                'working_hours' => ['start' => $i % 2 ? '12:00' : '09:00', 'end' => $i % 2 ? '20:00' : '17:00'],
            ]);
        });
    }

    private function catalogue(Branch $b): void
    {
        foreach ([
            ['CON-01', 'كشف عام', 'General consultation', 'consultation', 300], ['LAB-01', 'صورة دم كاملة CBC', 'CBC', 'lab', 120], ['RAD-01', 'سونار بطن', 'Abdominal ultrasound', 'radiology', 400],
            ['CON-02', 'كشف استشاري', 'Consultant visit', 'consultation', 500], ['PRO-02', 'حقن عضل / وريد', 'IM / IV injection', 'procedure', 50],
            ['PRO-04', 'تركيب كانيولا ومحلول', 'IV cannula & drip', 'procedure', 150], ['PRO-05', 'خياطة جرح بسيط', 'Simple suturing', 'procedure', 250],
            ['SES-01', 'جلسة ليزر', 'Laser session', 'session', 800], ['SES-03', 'جلسة علاج طبيعي', 'Physiotherapy session', 'session', 200],
            ['LAB-02', 'سكر صائم', 'Fasting blood sugar', 'lab', 40], ['LAB-03', 'وظائف كبد', 'Liver function tests', 'lab', 250], ['LAB-04', 'وظائف كلى', 'Kidney function tests', 'lab', 220],
            ['LAB-05', 'هيموجلوبين سكري HbA1c', 'HbA1c', 'lab', 180], ['RAD-02', 'أشعة صدر', 'Chest X-ray', 'radiology', 200], ['RAD-03', 'سونار حوض', 'Pelvic ultrasound', 'radiology', 350],
        ] as [$code, $ar, $en, $cat, $price]) {
            Service::query()->firstOrCreate(['code' => $code], ['name_ar' => $ar, 'name_en' => $en, 'category' => $cat, 'price' => $price]);
        }

        foreach ([
            ['باراسيتامول', 'Paracetamol', 'paracetamol', 'tablet', '500mg', '1 قرص', 'كل 8 ساعات', 3], ['إيبوبروفين', 'Ibuprofen', 'ibuprofen', 'tablet', '400mg', '1 قرص', 'مرتين يومياً بعد الأكل', 5],
            ['أموكسيسيلين', 'Amoxicillin', 'amoxicillin (penicillin class)', 'capsule', '500mg', '1 كبسولة', 'كل 8 ساعات', 7], ['أزيثروميسين', 'Azithromycin', 'azithromycin', 'tablet', '500mg', '1 قرص', 'مرة يومياً', 3],
            ['لوراتادين', 'Loratadine', 'loratadine', 'tablet', '10mg', '1 قرص', 'مرة يومياً', 7], ['أوميبرازول', 'Omeprazole', 'omeprazole', 'capsule', '20mg', '1 كبسولة', 'قبل الإفطار', 14],
            ['ميتفورمين', 'Metformin', 'metformin', 'tablet', '850mg', '1 قرص', 'مرتين يومياً', 30], ['أملوديبين', 'Amlodipine', 'amlodipine', 'tablet', '5mg', '1 قرص', 'مرة يومياً', 30],
            ['كريم هيدروكورتيزون', 'Hydrocortisone Cream', 'hydrocortisone', 'cream', '1%', 'طبقة رقيقة', 'مرتين يومياً', 7], ['شراب كاربوسيستين', 'Carbocisteine Syrup', 'carbocisteine', 'syrup', '250mg/5ml', '5 مل', '3 مرات يومياً', 5],
        ] as [$ar, $en, $gen, $form, $str, $dose, $freq, $days]) {
            Medicine::query()->firstOrCreate(['name_en' => $en], ['name_ar' => $ar, 'generic_name' => $gen, 'form' => $form, 'strength' => $str,
                'default_dose' => $dose, 'default_frequency' => $freq, 'default_days' => $days]);
        }
    }

    private function insurers()
    {
        return collect([['مصر للتأمين', 'Misr Insurance', 80], ['أليانز مصر', 'Allianz Egypt', 70], ['أكسا', 'AXA', 75], ['ميتلايف', 'MetLife', 80], ['جي آي جي', 'GIG Insurance', 60],
            ['بوبا', 'Bupa Egypt', 90], ['المهندس للتأمين', 'Al Mohandes Insurance', 70], ['قناة السويس للتأمين', 'Suez Canal Insurance', 65], ['نقابة المهندسين', 'Engineers Syndicate', 50], ['التأمين الصحي الشامل', 'Universal Health Insurance', 85]])
            ->map(fn ($r) => InsuranceCompany::create(['name_ar' => $r[0], 'name_en' => $r[1], 'coverage_percent' => $r[2]]));
    }

    private function patients($insurers)
    {
        $rows = [
            ['محمد علي حسن', 'Mohamed Ali Hassan', 'male', 45, 'O+', 'Penicillin', 'سكر من النوع الثاني'],
            ['فاطمة محمود إبراهيم', 'Fatma Mahmoud Ibrahim', 'female', 32, 'A+', null, null],
            ['يوسف أحمد عبد الرحمن', 'Youssef Ahmed', 'male', 8, 'B+', 'Ibuprofen', 'ربو شعبي'],
            ['مريم عادل سليمان', 'Mariam Adel', 'female', 27, 'AB+', null, null],
            ['عمر خالد الشربيني', 'Omar Khaled', 'male', 61, 'A-', 'Sulfa', 'ضغط مرتفع، قصور في الشريان التاجي'],
            ['هدى سمير فرج', 'Hoda Samir', 'female', 54, 'O-', null, 'قصور الغدة الدرقية'],
            ['كريم مصطفى زكي', 'Karim Mostafa', 'male', 19, 'B-', null, null],
            ['ليلى حسين عثمان', 'Laila Hussein', 'female', 38, 'A+', 'Aspirin', null],
            ['زياد ناصر الجمال', 'Ziad Nasser', 'male', 3, 'O+', null, null],
            ['نور الهدى رمضان', 'Nour El-Hoda Ramadan', 'female', 70, 'B+', null, 'سكر - ضغط - خشونة الركبة'],
        ];

        return collect($rows)->map(function ($r, $i) use ($insurers) {
            $ins = $i % 2 === 0 ? $insurers[$i % $insurers->count()] : null;
            $p = Patient::create([
                'file_number' => 'TMP-'.$i.'-'.uniqid(), 'name_ar' => $r[0], 'name_en' => $r[1], 'gender' => $r[2],
                'phone' => '01'.[0, 1, 2, 5][$i % 4].str_pad((string) (20000000 + $i * 731), 8, '0', STR_PAD_LEFT),
                'national_id' => ($r[2] === 'male' ? '2' : '3').str_pad((string) (8000000000000 + $i * 9137), 13, '0', STR_PAD_LEFT),
                'birth_date' => now()->subYears($r[3])->subDays(37 * $i)->toDateString(), 'blood_type' => $r[4],
                'allergies' => $r[5], 'chronic_conditions' => $r[6],
                'insurance_company_id' => $ins?->id, 'insurance_company' => $ins?->name_en, 'insurance_number' => $ins ? 'POL-'.(70100 + $i * 13) : null,
            ]);
            $p->update(['file_number' => 'P-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT)]);

            return $p;
        });
    }

    private function stock(Branch $b): void
    {
        foreach ([['GLV-001', 'قفازات طبية (علبة 100)', 120, 30, 300], ['SYR-005', 'سرنجات 5 مل', 40, 50, 400], ['MSK-010', 'كمامات جراحية', 300, 100, 25],
            ['PAR-500', 'باراسيتامول 500 مجم', 15, 20, 20], ['AMX-500', 'أموكسيسيلين 500 مجم', 60, 25, 200], ['ALC-100', 'كحول طبي 70%', 18, 10, -5],
            ['GAZ-010', 'شاش معقم', 200, 40, 600], ['CAN-022', 'كانيولا 22G', 85, 30, 500], ['NSL-500', 'محلول ملح 500 مل', 12, 24, 150], ['BND-010', 'رباط ضاغط', 45, 15, 900]] as [$sku, $name, $qty, $min, $days]) {
            StockItem::query()->firstOrCreate(['sku' => $sku], ['branch_id' => $b->id, 'name' => $name, 'quantity' => $qty, 'min_quantity' => $min, 'unit_cost' => random_int(3, 40), 'expiry_date' => now()->addDays($days)]);
        }
    }

    // ------------------------------------------------------------------ visits, billing & treasury
    private function visit(Doctor $d, Patient $p, Carbon $day, int $token, S $status, string $type = 'consultation', ?string $complaint = null): Appointment
    {
        $h = $d->working_hours;
        $start = Carbon::parse($day->toDateString().' '.$h['start'])->addMinutes(($token - 1) * $d->slot_minutes);

        return Appointment::create([
            'patient_id' => $p->id, 'doctor_id' => $d->id, 'clinic_id' => $d->clinic_id, 'branch_id' => $d->clinic->branch_id,
            'appointment_date' => $day->toDateString(), 'start_time' => $start->format('H:i:s'), 'end_time' => $start->copy()->addMinutes($d->slot_minutes)->format('H:i:s'),
            'visit_type' => $type, 'status' => $status->value, 'token_number' => $token,
            'chief_complaint' => $complaint ?? ['صداع مستمر منذ 3 أيام', 'متابعة نتيجة التحاليل', 'ألم في المعدة بعد الأكل', 'طفح جلدي وحكة', 'كحة وارتفاع في الحرارة', 'ألم أسفل الظهر', 'دوخة وضعف عام', 'ألم في الأذن', 'زغللة في النظر', 'ألم في الركبة'][$token % 10],
            'checked_in_at' => in_array($status, [S::CheckedIn, S::InProgress, S::Completed], true) ? $start->copy()->subMinutes(10) : null,
            'started_at' => in_array($status, [S::InProgress, S::Completed], true) ? $start : null,
            'cancel_reason' => $status === S::Cancelled ? 'اعتذار المريض' : null,
        ]);
    }

    /** 9 past working days: one closed cashier shift per day with visits, payments and an expense. */
    private function history(Branch $b, $doctors, $patients, array $staff): void
    {
        $billing = app(BillingService::class);
        $treasury = app(TreasuryService::class);
        $diagnoses = [['J06.9', 'التهاب الجهاز التنفسي العلوي'], ['K29.7', 'التهاب المعدة'], ['L20.9', 'إكزيما تأتبية'], ['M54.5', 'آلام أسفل الظهر'], ['N39.0', 'التهاب المسالك البولية'],
            ['H66.9', 'التهاب الأذن الوسطى'], ['H10.9', 'التهاب الملتحمة'], ['K02.9', 'تسوس الأسنان'], ['E11.9', 'سكر من النوع الثاني - متابعة'], ['G43.9', 'صداع نصفي']];
        $expenses = [['supplies', 'شراء مستلزمات طبية', 850], ['utilities', 'فاتورة كهرباء', 1200], ['maintenance', 'صيانة جهاز السونار', 600], ['other', 'ضيافة ومشروبات', 150],
            ['supplies', 'أدوات تعقيم', 420], ['rent', 'دفعة إيجار جزئية', 3000], ['utilities', 'إنترنت وتليفون', 450], ['maintenance', 'صيانة تكييف', 350], ['salaries', 'سلفة عامل نظافة', 500]];

        for ($k = 9; $k >= 1; $k--) {
            $day = today()->subDays($k);
            $cashier = $k % 2 ? $staff['reception'] : $staff['reception2'];
            $shift = $treasury->open($cashier, $b->id, 500);

            foreach ([0, 1] as $j) {                      // two completed visits per day
                $idx = ($k * 2 + $j) % 10;
                $d = $doctors[$idx];
                $p = $patients[$idx];
                $a = $this->visit($d, $p, $day, $j + 1, S::InProgress, $j === 1 && $k < 5 ? 'follow_up' : 'consultation');
                MedicalRecord::create(['patient_id' => $p->id, 'doctor_id' => $d->id, 'appointment_id' => $a->id,
                    'complaint' => $a->chief_complaint, 'examination' => 'الحالة العامة مستقرة، العلامات الحيوية في الحدود الطبيعية',
                    'icd_code' => $diagnoses[$idx][0], 'diagnosis' => $diagnoses[$idx][1], 'notes' => 'متابعة بعد أسبوعين عند الحاجة']);
                Vital::create(['patient_id' => $p->id, 'appointment_id' => $a->id, 'recorded_by' => $staff['nurse']->id, 'bp_systolic' => 110 + $idx * 3, 'bp_diastolic' => 70 + $idx,
                    'heart_rate' => 70 + $idx, 'temperature' => 36.6 + ($idx % 4) / 10, 'spo2' => 97 + $idx % 3, 'weight' => 60 + $idx * 3, 'height' => 160 + $idx, 'blood_sugar' => 90 + $idx * 12]);

                $inv = $billing->completeVisit($a);
                $a->update(['completed_at' => $day->copy()->setTime(13, 0)]);
                if ((float) $inv->total > 0) {
                    $billing->pay($inv, (float) $inv->total, $j ? 'card' : 'cash', $cashier);
                }
                $inv->update(['created_at' => $day->copy()->setTime(12, 30)]);
                Payment::query()->where('invoice_id', $inv->id)->update(['paid_at' => $day->copy()->setTime(12, 35)]);
            }

            [$cat, $desc, $amount] = $expenses[$k - 1];
            $treasury->addExpense(['category' => $cat, 'description' => $desc, 'amount' => $amount, 'spent_on' => $day->toDateString()], $cashier, $b->id);
            $expected = $treasury->summary($shift)['expected'];
            $treasury->close($shift, $expected + [0, 0, -20, 0, 10, 0, 0, -5, 0][$k - 1], $staff['accountant'], 'تسليم الوردية للمحاسب');
            $shift->update(['opened_at' => $day->copy()->setTime(9, 0), 'closed_at' => $day->copy()->setTime(21, 0)]);
        }
    }

    /** Today's live queue (10 appointments across all states) + the open shift. */
    private function today(Branch $b, $doctors, $patients, array $staff): void
    {
        $billing = app(BillingService::class);
        app(TreasuryService::class)->open($staff['reception'], $b->id, 1000);
        app(TreasuryService::class)->addExpense(['category' => 'supplies', 'description' => 'مياه وأكواب للانتظار', 'amount' => 120, 'spent_on' => today()->toDateString()], $staff['reception'], $b->id);
        $plan = [S::Completed, S::Completed, S::InProgress, S::CheckedIn, S::CheckedIn, S::CheckedIn, S::Confirmed, S::Scheduled, S::Scheduled, S::Cancelled];

        foreach ($plan as $i => $status) {
            $d = $doctors[$i];
            $p = $patients[($i + 3) % 10];
            $a = $this->visit($d, $p, today(), $i + 1, $status === S::Completed ? S::InProgress : $status, $i % 4 === 1 ? 'follow_up' : 'consultation');
            if (in_array($status, [S::CheckedIn, S::InProgress, S::Completed], true)) {
                Vital::create(['patient_id' => $p->id, 'appointment_id' => $a->id, 'recorded_by' => $staff['nurse2']->id, 'bp_systolic' => 120 + $i, 'bp_diastolic' => 80,
                    'heart_rate' => 76 + $i, 'temperature' => 37.0, 'spo2' => 98, 'weight' => 68 + $i, 'blood_sugar' => 105 + $i * 4]);
            }
            if ($status === S::Completed) {
                MedicalRecord::create(['patient_id' => $p->id, 'doctor_id' => $d->id, 'appointment_id' => $a->id, 'complaint' => $a->chief_complaint,
                    'examination' => 'احتقان بالحلق', 'icd_code' => 'J02.9', 'diagnosis' => 'التهاب البلعوم الحاد']);
                $inv = $billing->completeVisit($a);
                if ($i === 0 && (float) $inv->total > 0) {
                    $billing->pay($inv, (float) $inv->total, 'cash', $staff['reception']);      // the other one stays unpaid
                }
            }
        }
    }

    /** Stand-alone service invoices (lab / radiology / sessions) for insured patients -> more claims, one partial, one voided. */
    private function serviceInvoices(Branch $b, $patients, array $staff): void
    {
        $billing = app(BillingService::class);
        $codes = ['LAB-01', 'RAD-01', 'LAB-03', 'SES-03', 'RAD-02', 'LAB-05'];
        $services = Service::query()->whereIn('code', $codes)->pluck('id', 'code');
        $insured = $patients->filter(fn ($p) => $p->insurance_company_id)->values();

        foreach ($codes as $n => $code) {
            $p = $insured[$n % $insured->count()];
            $inv = $billing->invoiceServices($p, [['service_id' => $services[$code], 'quantity' => 1]], 0, $b->id);
            if ($n === 1) {
                $billing->pay($inv, round((float) $inv->total / 2, 2), 'cash', $staff['reception']);
            }
            if ($n === 5) {
                $billing->void($inv, 'تكرار في الإدخال', $staff['accountant']);
            }
        }
    }

    /** Move claims through every stage of the lifecycle. */
    private function claims(): void
    {
        $svc = app(ClaimService::class);
        $claims = InsuranceClaim::query()->with('invoice')->where('status', C::Draft->value)->orderBy('id')->get();
        foreach ($claims as $i => $c) {
            match ($i % 6) {
                0 => null,                                                                                  // draft
                1 => $svc->submit($c),                                                                       // submitted
                2 => $svc->decide($svc->submit($c), C::Approved, (float) $c->amount_claimed),               // approved (receivable)
                3 => $svc->decide($svc->submit($c), C::PartiallyApproved, round((float) $c->amount_claimed * 0.7, 2)),
                4 => $svc->decide($svc->submit($c), C::Rejected, 0, 'الخدمة غير مشمولة بالوثيقة'),
                5 => $svc->recordPayment($svc->decide($svc->submit($c), C::Approved, (float) $c->amount_claimed), (float) $c->amount_claimed),
            };
        }
    }

    private function clinicalExtras($doctors, $patients, array $staff): void
    {
        $rx = app(PrescriptionService::class);
        $meds = Medicine::query()->pluck('id', 'name_en');
        $sets = [['Paracetamol', 'Carbocisteine Syrup'], ['Omeprazole'], ['Hydrocortisone Cream', 'Loratadine'], ['Ibuprofen'], ['Azithromycin', 'Paracetamol'],
            ['Loratadine'], ['Paracetamol'], ['Ibuprofen', 'Omeprazole'], ['Metformin', 'Amlodipine'], ['Paracetamol', 'Omeprazole']];
        $visits = Appointment::query()->whereIn('status', [S::Completed->value, S::InProgress->value])->with(['doctor', 'patient'])->orderBy('id')->take(10)->get();

        foreach ($visits as $i => $a) {
            $items = collect($sets[$i])->map(fn ($name) => ['medicine_id' => $meds[$name], 'dose' => Medicine::find($meds[$name])->default_dose,
                'frequency' => Medicine::find($meds[$name])->default_frequency, 'duration_days' => Medicine::find($meds[$name])->default_days, 'instructions' => $i % 2 ? 'بعد الأكل' : null])->all();
            $rx->issue($a->doctor, $a->patient, $items, $a->id, $i % 3 ? 'ar' : 'en', $i % 2 ? 'الإكثار من السوائل والراحة' : null, true);

            $type = $i % 3 === 0 ? 'radiology' : 'lab';
            $lab = LabRequest::create(['patient_id' => $a->patient_id, 'doctor_id' => $a->doctor_id, 'appointment_id' => $a->id, 'type' => $type,
                'test_name' => $type === 'radiology' ? ['أشعة صدر', 'سونار بطن', 'أشعة ركبة', 'سونار حوض'][$i % 4] : ['CBC', 'سكر صائم', 'وظائف كبد', 'وظائف كلى', 'HbA1c', 'تحليل بول'][$i % 6],
                'status' => 'requested']);
            if ($i < 6) {
                app(LabService::class)->recordResult($lab, $type === 'radiology' ? 'لا توجد علامات مرضية واضحة' : 'جميع القيم في الحدود الطبيعية', null, $staff['nurse']);
            }
        }
    }

    private function attachments($patients, array $staff): void
    {
        $disk = Storage::disk(config('clinic.lab.disk'));
        $titles = ['تقرير أشعة صدر', 'نتيجة تحليل CBC', 'تقرير سونار بطن', 'رسم قلب ECG', 'تقرير طبي سابق', 'نتيجة وظائف كبد', 'أشعة ركبة', 'تقرير خروج من مستشفى', 'نتيجة HbA1c', 'روشتة خارجية'];

        foreach ($patients as $i => $p) {
            $path = 'patients/'.$p->id.'/demo-'.($i + 1).'.pdf';
            $disk->put($path, $this->pdf('DocDesk demo attachment #'.($i + 1).' - '.$p->file_number));
            PatientAttachment::create(['patient_id' => $p->id, 'title' => $titles[$i], 'path' => $path, 'mime' => 'application/pdf', 'size_kb' => 1, 'uploaded_by' => $staff['nurse']->id]);
        }
    }

    /** Minimal valid one-page PDF. */
    private function pdf(string $text): string
    {
        $stream = 'BT /F1 18 Tf 72 720 Td ('.addcslashes($text, '()\\').') Tj ET';
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream."\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $n => $o) {
            $offsets[] = strlen($out);
            $out .= ($n + 1)." 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= str_pad((string) $off, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $out.'trailer << /Size '.(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
