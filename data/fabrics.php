<?php
/**
 * "Know Your Fabric" content (F10), shown on views/fabrics.php.
 *
 * One entry per fabric. To add a fabric, copy an entry and change the text.
 *   slug        short id used in the page link (#kente)
 *   name, also  the fabric's name and other names it goes by
 *   origin      where it comes from
 *   technique   how it is made: Woven, Printed, Stamped, Dyed or Natural fibre
 *   image       a photo in images/ (e.g. 'fabrics/kente.jpg'), or null to show the drawn swatch below
 *   swatch      pattern drawn when there is no photo: kente, adinkra, adire, fugu, wax, linen, silk
 *   focus       which part of the photo to keep in view (CSS object-position), e.g. 'center 30%'
 *   intro       one line under the name
 *   story       a short paragraph
 *   meanings    optional list of [label, meaning] or [label, meaning, colour hex] (symbols, colours)
 *   feel, care  short facts
 *   search      word used for "Shop pieces in ..." (the shop search), or null to hide the link
 *
 * When the fabric list moves into the database (admin-managed), this file is the seed data.
 */
return [
    [
        'slug'      => 'kente',
        'name'      => 'Kente',
        'also'      => 'Kete, Nwentoma',
        'origin'    => 'Bonwire and the Volta Region, Ghana',
        'technique' => 'Woven',
        'image'     => 'hero/hero_kente_luxe.png',
        'swatch'    => 'kente',
        'focus'     => 'center 30%',
        'intro'     => 'The cloth of kings, woven strip by strip.',
        'story'     => 'Kente is hand-woven by Asante and Ewe weavers on narrow strip looms. Each strip is only a few inches wide; dozens are sewn edge to edge to make one cloth, so a single piece can take weeks. Once reserved for royalty and great occasions, it is now worn for graduations, weddings and celebrations around the world.',
        'meanings'  => [
            ['Gold', 'royalty, wealth and status', '#C9A227'],
            ['Green', 'growth, harvest and renewal', '#2E6B3A'],
            ['Blue', 'peace, harmony and love', '#1F4E8C'],
            ['Red', 'strength, sacrifice and passion', '#B23A2E'],
            ['Black', 'maturity and spiritual energy', '#1A1A1A'],
        ],
        'feel'      => 'Structured and substantial, with a slight sheen from silk or rayon threads.',
        'care'      => 'Dry clean, or hand wash cold and dry flat. Never wring. Store folded with tissue.',
        'search'    => 'kente',
    ],
    [
        'slug'      => 'adinkra',
        'name'      => 'Adinkra',
        'also'      => null,
        'origin'    => 'Ntonso, Ashanti Region, Ghana',
        'technique' => 'Stamped',
        'image'     => null,
        'swatch'    => 'adinkra',
        'focus'     => 'center',
        'intro'     => 'Proverbs printed by hand.',
        'story'     => 'Adinkra symbols are carved into pieces of calabash and stamped onto cloth with a thick dark ink made by boiling the bark of the badie tree. Every symbol stands for a proverb or idea, so a cloth can be read as well as worn. Darker Adinkra cloths were traditionally worn for mourning; bright ones for celebration.',
        'meanings'  => [
            ['Gye Nyame', '"except God": the supremacy of God'],
            ['Sankofa', '"go back and get it": learn from the past'],
            ['Dwennimmen', 'ram\'s horns: humility together with strength'],
            ['Nyame Dua', 'tree of God: God\'s presence and protection'],
        ],
        'feel'      => 'Usually a smooth cotton base; the stamped ink sits slightly on the surface.',
        'care'      => 'Hand-stamped ink is delicate: dry clean, or gentle hand wash cold, inside out.',
        'search'    => 'adinkra',
    ],
    [
        'slug'      => 'wax-print',
        'name'      => 'Ankara',
        'also'      => 'African wax print',
        'origin'    => 'Across West Africa; printed in Ghana in Tema and Akosombo',
        'technique' => 'Printed',
        'image'     => 'hero/hero_ankara_luxe.png',
        'swatch'    => 'wax',
        'focus'     => 'center 45%',
        'intro'     => 'Bold colour that tells the news of the day.',
        'story'     => 'Wax print takes its name from the wax-resist method used to print it: wax blocks the dye from parts of the cotton, leaving crisp patterns and the gentle crackle lines collectors look for. The method came from Indonesian batik by way of European mills in the 1800s, and West Africa made it its own. Many designs carry popular names and sayings, and new prints mark elections, anniversaries and big events.',
        'meanings'  => [],
        'feel'      => 'Crisp 100% cotton that softens with wear and holds its colour well.',
        'care'      => 'Machine wash cold, inside out, with similar colours. Iron on the reverse side.',
        'search'    => 'ankara',
    ],
    [
        'slug'      => 'adire',
        'name'      => 'Adire',
        'also'      => 'Yoruba indigo cloth',
        'origin'    => 'Abeokuta and Osogbo, south-west Nigeria',
        'technique' => 'Dyed',
        'image'     => null,
        'swatch'    => 'adire',
        'focus'     => 'center',
        'intro'     => 'Indigo, tied and resisted by hand.',
        'story'     => 'Adire means "tie and dye" in Yoruba. Women dyers create the patterns before the cloth meets the indigo: by tying it with raffia (oniko), stitching it (alabere) or painting it with cassava starch paste (eleko) that the dye cannot pass. No two cloths are ever exactly alike.',
        'meanings'  => [],
        'feel'      => 'Soft cotton with deep, slightly uneven blues that make every piece one of a kind.',
        'care'      => 'Hand wash cold on its own for the first few washes; indigo can bleed. Dry in the shade.',
        'search'    => 'adire',
    ],
    [
        'slug'      => 'fugu',
        'name'      => 'Fugu',
        'also'      => 'Batakari, smock',
        'origin'    => 'Northern Ghana: Tamale, Bolgatanga and Daboya',
        'technique' => 'Woven',
        'image'     => null,
        'swatch'    => 'fugu',
        'focus'     => 'center',
        'intro'     => 'The smock of the north, and of independence.',
        'story'     => 'Fugu is made from narrow strips of hand-woven cotton, usually in stripes of indigo, white and earth tones, sewn together into a loose smock. It is worn by chiefs, at festivals and every day across the north. Ghana\'s first leaders wore fugu when independence was declared in 1957, and it remains a proud national symbol.',
        'meanings'  => [],
        'feel'      => 'Thick, textured and hard-wearing; it gets softer and more personal with age.',
        'care'      => 'Hand wash cold and dry in the shade. Avoid bleach and tumble drying.',
        'search'    => 'smock',
    ],
    [
        'slug'      => 'linen',
        'name'      => 'Linen',
        'also'      => null,
        'origin'    => 'Woven from the flax plant',
        'technique' => 'Natural fibre',
        'image'     => 'hero/hero_linen_luxe.png',
        'swatch'    => 'linen',
        'focus'     => 'center 40%',
        'intro'     => 'Made for the heat.',
        'story'     => 'Linen is spun from the long fibres inside the stem of the flax plant. It lets air through and draws moisture away from the skin, which is why it stays cool on the hottest Accra afternoon. Its soft creases are part of its character, and it gets softer every time it is washed.',
        'meanings'  => [],
        'feel'      => 'Light and breathable with a natural, slightly textured hand.',
        'care'      => 'Wash cool on a gentle cycle, line dry, and iron while still slightly damp.',
        'search'    => 'linen',
    ],
    [
        'slug'      => 'silk',
        'name'      => 'Mulberry Silk',
        'also'      => null,
        'origin'    => 'Spun by silkworms fed on mulberry leaves',
        'technique' => 'Natural fibre',
        'image'     => 'products/osun_silk_wrap_2.png',
        'swatch'    => 'silk',
        'focus'     => 'center 35%',
        'intro'     => 'Fluid, cool and luminous.',
        'story'     => 'Mulberry silk comes from silkworms raised on a diet of mulberry leaves, which gives the longest and most even silk threads. The result drapes like water, catches the light and feels cool on the skin: the fabric behind our wrap dresses and kimonos.',
        'meanings'  => [],
        'feel'      => 'Smooth and fluid with a soft lustre.',
        'care'      => 'Dry clean, or hand wash cold with a mild soap. Don\'t wring; dry flat away from the sun.',
        'search'    => 'silk',
    ],
];
