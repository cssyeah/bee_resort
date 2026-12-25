<?php

/**
 * Demo texts without real places: the mockup is set in Vietnam, the product is set on "Maré Island", a made-up island.
 * Applied to the HTML of the mockup when seed.php reads it. Spaces match any white space; longer texts win.
 */
function globalTexts(string $html): string
{
    static $map = null, $regex = '';

    if ($map === null) {
        $map = [
            // story of the journal
            "Seven days along Vietnam's southern coast" => 'Seven days along the southern coast',
            'From the floating markets of the Mekong to the quiet beaches of Phu Quoc' => 'From the floating markets of the river to the quiet beaches of the island',
            'from the Mekong Delta to Phu Quoc' => 'from the river delta to the island',
            'The south of Vietnam rewards the slow traveller.' => 'The south rewards the slow traveller.',
            'the warm, shallow waters of the Gulf of Thailand' => 'the warm, shallow waters of the southern sea',
            'Saigon, gently' => 'The old port, gently',
            'Land in Ho Chi Minh City and resist' => 'Land in the city and resist',
            'the old post office and Ben Thanh market, then retreat to a café in District 3 for iced coffee with condensed milk' => 'the old post office and the covered market, then retreat to a café by the canal for an iced coffee',
            'eat broken rice and grilled pork on a plastic stool' => 'eat grilled fish and warm bread at a street table',
            'Drive three hours south to Can Tho. Rise before dawn for the Cai Rang floating market' => 'Drive three hours south to the river towns. Rise before dawn for the floating market',
            'durian, rambutan and pomelo' => 'mango, papaya and lime',
            'Wooden boats on a river in the Mekong Delta' => 'Wooden boat on calm water',
            'Morning on the river near Can Tho.' => 'Morning on the water, before the market opens.',
            'From Can Tho, it is a short flight — or a slower ferry from Rach Gia — to Phu Quoc.' => 'From the river, it is a short flight — or a slower ferry — to Maré Island.',
            'itineraries across Vietnam' => 'itineraries across the region',
            'In the Delta, the river' => 'In the delta, the river',
            'River boats' => 'Wooden boat on calm water',
            'the flavours of Phu Quoc' => 'the flavours of the island',
            'Fish sauce, pepper and' => 'Sea salt, pepper and',
            'The Mekong Delta' => 'The river delta', 'the Mekong Delta' => 'the river delta', 'rum from the Mekong' => 'rum from the next island', 'Mekong' => 'River life',
            // people
            'the Tran family' => 'the Okoro family', 'The Nguyen family' => 'The Moreau family', 'Architect Vo Thanh Ha' => 'Architect Clara Voss',
            'Nguyen Van Hai' => 'Marco Silva', 'Le Minh Anh' => 'Elena Costa', 'chef Minh Anh' => 'chef Elena', 'Tran Thu Ha' => 'Sofia Lind', 'Hoang Lan · Hanoi' => 'Laura B. · Toronto',
            // island
            'on the quiet northern coast of Phu Quoc, Vietnam' => 'on the quiet northern coast of Maré Island',
            'the northern tip of Phu Quoc' => 'the northern tip of the island',
            'the island of Phu Quoc' => 'Maré Island',
            'Phu Quoc International Airport' => 'the international airport',
            'Pick Phu Quoc pepper' => 'Pick island pepper',
            "Phu Quoc's national park" => "the island's national park",
            'Phu Quoc pearl powder' => 'Sea pearl powder',
            'Has lived on Phu Quoc' => 'Has lived on the island',
            'Do I need a visa to visit Phu Quoc?' => 'Do I need a visa to visit?',
            'Phu Quoc offers visa exemption for stays of up to 30 days for most nationalities arriving directly on international flights. Please check' => 'Most nationalities can stay for up to 30 days without a visa. Please check',
            'Direct flights to Phu Quoc (PQC) from Hanoi, Saigon, Bangkok, Singapore and Seoul.' => 'Direct flights to the island from Dubai, London, Singapore, Sydney and Tokyo.',
            'Fast ferry from Rach Gia or Ha Tien to Bai Vong port, 50 minutes away.' => 'Fast ferry from the mainland to the harbour, 50 minutes away.',
            'Bai Dai, Ganh Dau, Phu Quoc, Vietnam' => '1 Coral Bay Road, Maré Island',
            'Phu Quoc, Kien Giang, Vietnam' => 'Maré Island',
            'Bai Dai, Ganh Dau' => '1 Coral Bay Road',
            'Bai+Dai+Phu+Quoc' => 'Baa+Atoll+Maldives',
            'Phu Quoc' => 'Maré Island', 'Bai Dai' => 'Coral Bay', 'Ganh Dau' => 'North Point', 'boats at Ganh Dau' => 'boats at North Point',
            'by carpenters from Ham Ninh' => 'by carpenters from the east coast', 'are woven in Ma Chau' => 'are woven on village looms',
            'Sunset cruise to An Thoi' => 'Sunset cruise to the South Islets',
            'Meet the boats at Ganh Dau, visit the market and a fish-sauce house.' => 'Meet the boats at North Point, visit the market and the old smokehouse.',
            'Boats on a river in Vietnam' => 'Boats moored off a quiet beach',
            'Temples &amp; pagodas' => 'Temples &amp; shrines',
            'Ho Quoc pagoda and Dinh Cau shrine with a local historian.' => 'The hilltop temple and the harbour shrine with a local historian.',
            'Lanterns in an old town street' => 'Small temple on a lake between green cliffs',
            'Dinh Cau at dusk' => 'Harbour temple at dusk',
            'the quiet channels of Rach Tram' => 'the quiet channels of Heron River',
            'Tailor-made journeys to Ha Long Bay, Hoi An or the Mekong Delta.' => 'Tailor-made journeys to limestone bays, old trading towns and river deltas.',
            // kitchen, spa, bar
            'the flavours of the Gulf of Thailand' => 'the flavours of the southern sea',
            'fish sauce aged in wooden barrels in Duong Dong' => 'sea salt from the pans behind the harbour',
            'Vietnamese rum, rice spirit' => 'island rum, coconut spirit', 'Vietnamese drip-coffee set' => 'pour-over coffee set',
            'A Saigon jazz trio plays standards and Vietnamese ballads' => 'A jazz trio plays standards and island ballads',
            'the best meal we had in Vietnam' => 'the best meal of our whole trip',
            'traditional Vietnamese healing' => 'traditional Asian healing', 'organic products made in Vietnam' => 'organic products from small makers', 'Vietnamese Acupressure' => 'Traditional Acupressure',
            'place to stay in Southeast Asia' => 'place to stay in the tropics',
            // contact: example.com and 555-01xx never belong to anyone
            '+84 297 3999 888' => '+1 202 555 0188', '+842973999888' => '+12025550188', '+84 297 3999 000' => '+1 202 555 0100', '+842973999000' => '+12025550100', '@mareresort.vn' => '@example.com',
        ];
        uksort($map, static fn ($a, $b) => \strlen($b) <=> \strlen($a));
        $regex = '~' . implode('|', array_map(static fn ($k) => str_replace(['\ ', ' '], '\s+', preg_quote($k, '~')), array_keys($map))) . '~u';
    }

    return preg_replace_callback($regex, static fn ($m) => $map[preg_replace('/\s+/u', ' ', $m[0])], $html);
}
