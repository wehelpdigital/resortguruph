<?php
// A short answer above the text of a blog post (resources/views/blog/show.blade.php). Key: the post's slug.
// Fares in pesos only when the owner asks for them: an approximate range, with the month it was checked. The day it was written goes in database/data/page_links.php ('changed'), for the sitemap.
// 'photo' (optional): src, alt, credit, credit_url. 'lede' (optional): the answer in a line or two, shown under the title instead of the post's subtitle.
return [
    'baguio-to-sagada-bus-gl-trans-honest-guide' => [
        'lede' => 'GL Trans buses to Sagada leave the Dangwa terminal in Baguio from about 6 am to 1 pm. The trip takes about 5 to 6 hours.',
        'heading' => 'Baguio to Sagada by bus: the short answer',
        'text' => 'The GL Trans bus from Baguio to Sagada leaves from the Dangwa terminal in the Magsaysay area and takes about five to six hours on the Halsema Highway. Buses leave from early in the morning until about 1 pm. Expect to pay roughly 330 to 450 pesos one way.',
        'photo' => [
            'src' => '/storage/rg-media/places/halsema-half-tunnel-atok.jpg',
            'alt' => 'The Halsema Highway under a rock overhang in Atok, Benguet, on the way from Baguio to Sagada',
            'credit' => 'Photo: Patrickroque01, Wikimedia Commons (CC BY-SA 4.0)',
            'credit_url' => 'https://commons.wikimedia.org/wiki/File:Halsema_Highway_Atok_Half-tunnel_(Atok,_Benguet;_12-03-2022).jpg',
        ],
        'points' => [
            'Schedule' => 'From about 6 am to about 1 pm. Some listings also show trips at 3 am and 5:30 am. Trip times change, so confirm at the terminal the day before.',
            'Fare' => 'Roughly 330 to 450 pesos one way, going by online listings checked in December 2026. Older figures, like the 250 to 300 pesos in the text below, are lower. This is an estimate, not an official GL Trans fare, so ask at the counter and bring cash.',
            'Travel time' => 'About 5 to 6 hours',
            'Terminal in Baguio' => 'Dangwa, in the Magsaysay area, about a 10-minute walk from Burnham Park',
        ],
    ],
];
