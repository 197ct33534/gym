<?php

return [
    'days' => [1 => 'Thứ hai', 2 => 'Thứ ba', 3 => 'Thứ tư', 4 => 'Thứ năm', 5 => 'Thứ sáu', 6 => 'Thứ bảy', 7 => 'Chủ nhật'],
    'exercises' => [
        'press' => ['Đẩy ngực máy', 'Ngực'], 'fly' => ['Ép ngực máy', 'Ngực'], 'row' => ['Kéo cáp ngồi', 'Lưng'], 'pull' => ['Kéo xô máy', 'Lưng'],
        'legs' => ['Đạp đùi máy', 'Đùi'], 'curl' => ['Gập chân máy', 'Đùi sau'], 'extension' => ['Duỗi chân máy', 'Đùi trước'],
        'shoulder' => ['Đẩy vai máy', 'Vai'], 'lateral' => ['Nâng tạ ngang', 'Vai'], 'triceps' => ['Duỗi tay cáp', 'Tay sau'], 'biceps' => ['Cuốn tạ đơn', 'Tay trước'],
        'bridge' => ['Nâng hông', 'Mông'], 'calves' => ['Nhón gót', 'Bắp chân'], 'squat' => ['Squat với ghế', 'Chân'],
    ],
    'guides' => [
        'press' => 'Chỉnh ghế để tay cầm ngang ngực. Tựa lưng, đẩy tay cầm ra trước rồi từ từ thu về.',
        'fly' => 'Giữ lưng áp đệm và khuỷu hơi cong. Khép hai tay trước ngực rồi mở chậm trong tầm thoải mái.',
        'row' => 'Giữ thân ổn định. Kéo tay cầm về phía bụng, đưa khuỷu ra sau rồi duỗi tay có kiểm soát.',
        'pull' => 'Giữ chân dưới đệm, kéo thanh về phía ngực trên rồi từ từ đưa lên. Tránh kéo sau gáy.',
        'legs' => 'Đặt bàn chân chắc trên bàn đạp, lưng và hông tựa đệm. Hạ chậm rồi đẩy lên, tránh khóa gối.',
        'curl' => 'Đặt trục máy ngang khớp gối, đệm phía trên gót. Gập gối rồi từ từ duỗi ra.',
        'extension' => 'Giữ lưng tựa ghế và chỉnh trục máy ngang gối. Duỗi chân lên rồi hạ chậm.',
        'shoulder' => 'Đặt tay cầm ngang vai và tựa lưng. Đẩy lên trong tầm thoải mái rồi hạ chậm.',
        'lateral' => 'Giữ khuỷu hơi cong. Nâng tay sang hai bên đến ngang vai rồi hạ chậm, tránh lấy đà.',
        'triceps' => 'Giữ khuỷu sát thân. Duỗi tay kéo cáp xuống rồi trở về có kiểm soát.',
        'biceps' => 'Giữ cánh tay sát thân. Gập khuỷu nâng tạ lên, hạ chậm và tránh đung đưa thân.',
        'bridge' => 'Nằm ngửa, gập gối và đặt chân chắc trên sàn. Nâng hông đến khi thân và đùi thẳng hàng rồi hạ xuống.',
        'calves' => 'Bám điểm tựa, nâng gót chân lên, dừng ngắn rồi hạ từ từ.',
        'squat' => 'Đứng trước ghế chắc chắn. Đưa hông ra sau, chạm nhẹ mặt ghế rồi đứng lên, giữ bàn chân áp sàn.',
    ],
    'template' => [
        1 => ['Thân trên · Đẩy', ['press', 'fly', 'triceps']],
        2 => ['Thân dưới · Đùi', ['legs', 'extension', 'calves']],
        3 => ['Thân trên · Kéo', ['row', 'pull', 'biceps']],
        5 => ['Thân dưới · Hông', ['bridge', 'curl', 'squat']],
        6 => ['Vai và tay', ['shoulder', 'lateral', 'triceps', 'biceps']],
    ],
];
