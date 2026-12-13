<?php
// creates the data folder and some sample data on first run
// delete the data folder to start from zero

function setup_data(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }

    if (!is_file(DATA_DIR . '/.htaccess')) {
        file_put_contents(DATA_DIR . '/.htaccess', "Require all denied\n");
    }

    if (!is_file(data_path('settings'))) {
        write_json('settings', ['hourly_rate' => 750, 'tax_rate' => 20]);
    }

    if (!is_file(data_path('users'))) {
        write_json('users', [
            make_user('u1', 'Service Manager', 'admin', 'admin123', 'admin'),
            make_user('u2', 'Ahmet Usta', 'technician', '1234', 'technician'),
            make_user('u3', 'Mehmet Usta', 'technician2', '1234', 'technician'),
            make_user('u4', 'Elif Demir', 'staff', '1234', 'staff'),
            make_user('u5', 'Selin Aksoy', 'selin', '1234', 'admin'),
            make_user('u6', 'Hasan Kurt', 'hasan', '1234', 'technician'),
            make_user('u7', 'Burak Yıldırım', 'burak', '1234', 'technician'),
            make_user('u8', 'Oğuz Tan', 'oguz', '1234', 'technician'),
            make_user('u9', 'Serkan Avcı', 'serkan', '1234', 'technician'),
            make_user('u10', 'Kemal Şen', 'kemal', '1234', 'technician', false),
            make_user('u11', 'Zeynep Aydın', 'zeynep', '1234', 'staff'),
            make_user('u12', 'Merve Koç', 'merve', '1234', 'staff'),
            make_user('u13', 'Can Erdem', 'can', '1234', 'staff'),
        ]);
    }

    if (!is_file(data_path('parts'))) {
        write_json('parts', [
            ['id' => 'p1', 'code' => 'OF-001', 'name' => 'Oil filter', 'price' => 350, 'stock' => 25],
            ['id' => 'p2', 'code' => 'EO-530', 'name' => 'Engine oil 5W-30 (4L)', 'price' => 1450, 'stock' => 18],
            ['id' => 'p3', 'code' => 'AF-010', 'name' => 'Air filter', 'price' => 420, 'stock' => 20],
            ['id' => 'p4', 'code' => 'CF-020', 'name' => 'Cabin filter', 'price' => 300, 'stock' => 15],
            ['id' => 'p5', 'code' => 'BP-100', 'name' => 'Front brake pads', 'price' => 1850, 'stock' => 8],
            ['id' => 'p6', 'code' => 'BD-110', 'name' => 'Front brake disc', 'price' => 2100, 'stock' => 6],
            ['id' => 'p7', 'code' => 'TB-200', 'name' => 'Timing belt kit', 'price' => 6200, 'stock' => 3],
            ['id' => 'p8', 'code' => 'BT-072', 'name' => 'Battery 72Ah', 'price' => 3900, 'stock' => 5],
            ['id' => 'p9', 'code' => 'WB-300', 'name' => 'Wiper blades', 'price' => 480, 'stock' => 12],
        ]);
    }

    if (!is_file(data_path('services'))) {
        write_json('services', array_merge(sample_services(), more_services()));
    }
}

function make_user($id, $name, $username, $password, $role, $active = true): array
{
    return [
        'id' => $id,
        'name' => $name,
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'active' => $active,
        'created_at' => now(),
    ];
}

function history_row($date, $userId, $userName, $role, $action, $from, $to, $note): array
{
    return [
        'date' => $date, 'user_id' => $userId, 'user' => $userName, 'role' => $role,
        'action' => $action, 'from' => $from, 'to' => $to, 'note' => $note,
    ];
}

function sample_services(): array
{
    $d = function ($when) {
        return date('Y-m-d H:i:s', strtotime($when));
    };
    $y = date('Y');

    return [
        [
            'id' => 's1', 'record_no' => "SRV-$y-0001", 'tracking_code' => 'TS-A7K3P9',
            'customer_name' => 'Ayşe Yılmaz', 'phone' => '05321234567', 'email' => 'ayse@example.com',
            'plate' => '35 ABC 123', 'brand' => 'Renault', 'model' => 'Clio', 'serial_no' => 'VF1RJA00012345678',
            'km' => 84500, 'complaint' => 'Noise from the front when braking.',
            'status' => 'waiting_approval', 'technician_id' => 'u2', 'created_by' => 'u4', 'tax_rate' => 20,
            'created_at' => $d('-2 days 09:15'), 'updated_at' => $d('-1 day 14:40'),
            'parts' => [
                ['id' => 'x1', 'part_id' => 'p5', 'name' => 'Front brake pads', 'qty' => 1, 'unit_price' => 1850, 'added_by' => 'Ahmet Usta', 'date' => $d('-1 day 14:20')],
            ],
            'labor' => [
                ['id' => 'x2', 'description' => 'Brake pad change and check', 'hours' => 1.5, 'rate' => 750, 'added_by' => 'Ahmet Usta', 'date' => $d('-1 day 14:25')],
            ],
            'history' => [
                history_row($d('-2 days 09:15'), 'u4', 'Elif Demir', 'staff', 'Record opened', null, 'received', 'Car dropped off by the customer.'),
                history_row($d('-1 day 10:05'), 'u2', 'Ahmet Usta', 'technician', 'Status changed', 'received', 'diagnosis', 'Car is on the lift, checking the brakes.'),
                history_row($d('-1 day 14:40'), 'u2', 'Ahmet Usta', 'technician', 'Status changed', 'diagnosis', 'waiting_approval', 'Front pads are worn out, need to be replaced. Discs are fine.'),
            ],
        ],
        [
            'id' => 's2', 'record_no' => "SRV-$y-0002", 'tracking_code' => 'TS-M4Q8R2',
            'customer_name' => 'Mehmet Kaya', 'phone' => '05439876543', 'email' => '',
            'plate' => '35 KLM 456', 'brand' => 'Fiat', 'model' => 'Egea', 'serial_no' => 'ZFA35600006123456',
            'km' => 120300, 'complaint' => 'Regular maintenance (120.000 km).',
            'status' => 'ready', 'technician_id' => 'u3', 'created_by' => 'u4', 'tax_rate' => 20,
            'created_at' => $d('-1 day 08:45'), 'updated_at' => $d('-2 hours'),
            'parts' => [
                ['id' => 'x3', 'part_id' => 'p1', 'name' => 'Oil filter', 'qty' => 1, 'unit_price' => 350, 'added_by' => 'Mehmet Usta', 'date' => $d('-1 day 10:00')],
                ['id' => 'x4', 'part_id' => 'p2', 'name' => 'Engine oil 5W-30 (4L)', 'qty' => 1, 'unit_price' => 1450, 'added_by' => 'Mehmet Usta', 'date' => $d('-1 day 10:01')],
                ['id' => 'x5', 'part_id' => 'p3', 'name' => 'Air filter', 'qty' => 1, 'unit_price' => 420, 'added_by' => 'Mehmet Usta', 'date' => $d('-1 day 10:02')],
            ],
            'labor' => [
                ['id' => 'x6', 'description' => 'Maintenance labor', 'hours' => 1, 'rate' => 750, 'added_by' => 'Mehmet Usta', 'date' => $d('-1 day 10:05')],
            ],
            'history' => [
                history_row($d('-1 day 08:45'), 'u4', 'Elif Demir', 'staff', 'Record opened', null, 'received', 'Came with an appointment.'),
                history_row($d('-1 day 09:30'), 'u3', 'Mehmet Usta', 'technician', 'Status changed', 'received', 'diagnosis', 'Checking what needs to be done.'),
                history_row($d('-1 day 10:10'), 'u3', 'Mehmet Usta', 'technician', 'Status changed', 'diagnosis', 'waiting_approval', 'Oil and filters need to be changed.'),
                history_row($d('-1 day 11:00'), 'u4', 'Elif Demir', 'staff', 'Status changed', 'waiting_approval', 'in_repair', 'Customer approved on the phone.'),
                history_row($d('-5 hours'), 'u3', 'Mehmet Usta', 'technician', 'Status changed', 'in_repair', 'testing', 'Maintenance done, going for a test drive.'),
                history_row($d('-2 hours'), 'u3', 'Mehmet Usta', 'technician', 'Status changed', 'testing', 'ready', 'Test drive was ok.'),
            ],
        ],
        [
            'id' => 's3', 'record_no' => "SRV-$y-0003", 'tracking_code' => 'TS-Z2X6C5',
            'customer_name' => 'Zeynep Demir', 'phone' => '05051112233', 'email' => '',
            'plate' => '34 XYZ 789', 'brand' => 'Toyota', 'model' => 'Corolla', 'serial_no' => 'NMTBZ3BE70R123456',
            'km' => 45000, 'complaint' => 'Check engine light is on, shaking at idle.',
            'status' => 'received', 'technician_id' => null, 'created_by' => 'u4', 'tax_rate' => 20,
            'created_at' => $d('-1 hour'), 'updated_at' => $d('-1 hour'),
            'parts' => [], 'labor' => [],
            'history' => [
                history_row($d('-1 hour'), 'u4', 'Elif Demir', 'staff', 'Record opened', null, 'received', 'Customer left the car, will call in the evening.'),
            ],
        ],
    ];
}


// more sample records so the list doesn't look empty
// [customer, phone, plate, brand, model, vin, km, complaint, status, technician, staff, days ago, parts, labor]
function more_services(): array
{
    $rows = [
        ['Ali Şimşek', '05301234501', '35 BDR 410', 'Volkswagen', 'Passat', 'WVWZZZ3CZ8E123401', 156000, 'Timing belt change is due.', 'in_repair', 'u6', 'u11', 1, [['p7', 1]], [['Timing belt change', 3]]],
        ['Burcu Kara', '05312223344', '35 FG 2231', 'Hyundai', 'i20', 'NLHBB51CBKZ123402', 38000, 'Battery is dead, car does not start.', 'delivered', 'u7', 'u12', 6, [['p8', 1]], [['Battery change and charging test', 0.5]]],
        ['Cem Doğan', '05423334455', '35 CD 789', 'Ford', 'Focus', 'WF0PXXGCHPJ123403', 97000, 'Regular maintenance and wipers.', 'testing', 'u8', 'u4', 2, [['p1', 1], ['p2', 1], ['p9', 1]], [['Maintenance labor', 1]]],
        ['Derya Öztürk', '05054445566', '34 DRY 55', 'Honda', 'Civic', 'NLAFC1760MW123404', 61000, 'Brakes are making a squeaking noise.', 'diagnosis', 'u9', 'u11', 0, [], []],
        ['Erkan Bulut', '05335556677', '35 EB 1907', 'Opel', 'Astra', 'W0LBD6EB5KG123405', 132000, 'Air conditioning smells bad.', 'ready', 'u6', 'u13', 3, [['p4', 1]], [['AC cleaning', 1]]],
        ['Funda Çakır', '05446667788', '35 FC 600', 'Peugeot', '208', 'VR3UPHNKSKT123406', 25000, 'Check engine light came on.', 'received', null, 'u12', 0, [], []],
        ['Gürkan Acar', '05367778899', '09 GA 909', 'Dacia', 'Duster', 'UU1HSDACN5K123407', 88000, 'Front brakes feel weak.', 'waiting_approval', 'u7', 'u4', 1, [['p5', 1], ['p6', 2]], [['Brake pad and disc change', 2]]],
        ['Hülya Tekin', '05078889900', '35 HT 4545', 'Skoda', 'Octavia', 'TMBJJ7NE6L0123408', 74000, 'Wants a quote for maintenance, decided not to do it.', 'cancelled', 'u8', 'u11', 5, [['p1', 1], ['p2', 1]], [['Maintenance labor', 1]]],
        ['İsmail Uçar', '05389990011', '35 IU 321', 'Toyota', 'Yaris', 'VNKKD3D300A123409', 52000, 'Regular maintenance.', 'delivered', 'u9', 'u13', 9, [['p1', 1], ['p2', 1], ['p3', 1]], [['Maintenance labor', 1]]],
        ['Jale Ersoy', '05551112299', '35 JE 77', 'Renault', 'Megane', 'VF1RFB00X63123410', 143000, 'Car shakes when braking at high speed.', 'in_repair', 'u2', 'u12', 2, [['p6', 2]], [['Brake disc change', 1.5]]],
        ['Kaan Polat', '05362223311', '35 KP 1881', 'Fiat', 'Doblo', 'ZFA26300006123411', 201000, 'Strange noise from the engine.', 'diagnosis', 'u3', 'u4', 1, [], []],
        ['Lale Tunç', '05473334422', '35 LT 202', 'BMW', '320i', 'WBA8E1105KA123412', 69000, 'Wipers and cabin filter change.', 'delivered', 'u6', 'u11', 12, [['p9', 1], ['p4', 1]], [['Filter and wiper change', 0.5]]],
        ['Mert Aslan', '05384445533', '35 MA 999', 'Mercedes', 'C200', 'WDD2050421F123413', 115000, 'Air filter and oil change.', 'received', null, 'u13', 0, [], []],
        ['Nur Yavuz', '05065556644', '45 NY 45', 'Citroen', 'C3', 'VF7SXHMZ6GT123414', 47000, 'Battery warning light on the dashboard.', 'testing', 'u9', 'u12', 2, [['p8', 1]], [['Battery and charging system check', 1]]],
    ];

    $parts = [];
    foreach (read_json('parts') as $p) {
        $parts[$p['id']] = $p;
    }
    $notes = [
        'received' => 'Car received from the customer.',
        'diagnosis' => 'Car is on the lift, checking the problem.',
        'waiting_approval' => 'Problem found, cost sent to the customer.',
        'in_repair' => 'Customer approved, repair started.',
        'testing' => 'Repair finished, testing the car.',
        'ready' => 'Test was ok, car is ready.',
        'delivered' => 'Car delivered and payment received.',
        'cancelled' => 'Customer did not approve the cost.',
    ];
    // who does each step
    $doneBy = [
        'diagnosis' => 'tech', 'waiting_approval' => 'tech', 'in_repair' => 'staff',
        'testing' => 'tech', 'ready' => 'tech', 'delivered' => 'staff', 'cancelled' => 'staff',
    ];

    $year = date('Y');
    $list = [];
    $n = 4;

    foreach ($rows as $k => $row) {
        [$name, $phone, $plate, $brand, $model, $vin, $km, $complaint, $status, $tech, $staff, $daysAgo, $usedParts, $labor] = $row;

        $time = strtotime("-$daysAgo days 09:00") + $k * 600;
        $date = function () use (&$time) {
            $d = date('Y-m-d H:i:s', $time);
            $time += 5400; // next step 1.5 hours later
            return $d;
        };

        $r = [
            'id' => 's' . $n,
            'record_no' => sprintf('SRV-%s-%04d', $year, $n),
            'tracking_code' => make_tracking_code($list),
            'customer_name' => $name, 'phone' => $phone, 'email' => '',
            'plate' => $plate, 'brand' => $brand, 'model' => $model, 'serial_no' => $vin,
            'km' => $km, 'complaint' => $complaint,
            'status' => $status, 'technician_id' => $tech, 'created_by' => $staff, 'tax_rate' => 20,
            'created_at' => '', 'updated_at' => '',
            'parts' => [], 'labor' => [], 'history' => [],
        ];

        $staffName = user_name_seed($staff);
        $techName = user_name_seed($tech);

        $r['created_at'] = $date();
        $r['history'][] = history_row($r['created_at'], $staff, $staffName, 'staff', 'Record opened', null, 'received', $notes['received']);

        // walk the normal path up to the current status
        $path = $status === 'cancelled' ? ['diagnosis', 'waiting_approval', 'cancelled'] : array_slice(MAIN_FLOW, 1, array_search($status, MAIN_FLOW));
        $prev = 'received';
        foreach ($path as $step) {
            $d = $date();
            if ($step === 'diagnosis') {
                foreach ($usedParts as $j => [$pid, $qty]) {
                    $r['parts'][] = ['id' => "s{$n}p$j", 'part_id' => $pid, 'name' => $parts[$pid]['name'], 'qty' => $qty,
                        'unit_price' => $parts[$pid]['price'], 'added_by' => $techName, 'date' => $d];
                }
                foreach ($labor as $j => [$desc, $hours]) {
                    $r['labor'][] = ['id' => "s{$n}l$j", 'description' => $desc, 'hours' => $hours, 'rate' => 750,
                        'added_by' => $techName, 'date' => $d];
                }
            }
            $byTech = $doneBy[$step] === 'tech';
            $r['history'][] = history_row($d, $byTech ? $tech : $staff, $byTech ? $techName : $staffName,
                $byTech ? 'technician' : 'staff', 'Status changed', $prev, $step, $notes[$step]);
            $prev = $step;
        }

        $r['updated_at'] = end($r['history'])['date'];
        $list[] = $r;
        $n++;
    }

    return $list;
}

function user_name_seed($id): string
{
    foreach (read_json('users') as $u) {
        if ($u['id'] === $id) return $u['name'];
    }
    return '-';
}
