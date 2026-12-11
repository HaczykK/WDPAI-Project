<?php

declare(strict_types=1);

namespace App\Controller;


final class DefaultController extends AppController
{
    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => 'DoGrywka - Baza',
            'activeNav' => 'home',
        ]);
    }

    public function faq(): void
    {
        $faqSections = [
            [
                'id' => 'pomoc',
                'tag' => '01 // START I ZAPISY',
                'title' => 'Organizacja ustawek i rezerwacje',
                'items' => [
                    [
                        'question' => 'Jak działa DoGrywka i jak dołączyć do ustawki?',
                        'answer' => 'Wybierasz aktywną zbiórkę z Bazy lub na mapie Krakowa w Rejonie (np. okolice ul. Reymonta, Parku Jordana lub Błoń) i jednym kliknięciem rezerwujesz miejsce w składzie. Gdy komplet jest pełny, trafiasz na ławkę rezerwowych.',
                    ],
                    [
                        'question' => 'Czy DoGrywka liczy gole, asysty albo faule z meczu?',
                        'answer' => 'Nie. Platforma służy wyłącznie do zwoływania składów, rezerwacji obiektów, rozliczania zrzutek oraz budowania wiarygodnej obecności. Vlepki i rangi nagradzają frekwencję, punktualność, czyste konto ze zrzutek i organizację.',
                    ],
                    [
                        'question' => 'Co się dzieje, gdy ktoś zrezygnuje przed meczem?',
                        'answer' => 'Jeśli wypiszesz się ze składu odpowiednio wcześnie w Szatni lub na karcie ustawki, miejsce automatycznie zwalnia się dla kolejnej osoby z listy rezerwowych.',
                    ],
                ],
            ],
            [
                'id' => 'zrzutki',
                'tag' => '02 // ZRZUTKI BLIK',
                'title' => 'Koszty obiektu i rozliczenia',
                'items' => [
                    [
                        'question' => 'Jak wyliczana jest kwota zrzutki na osobę?',
                        'answer' => 'Podczas tworzenia ustawki organizator podaje całkowity koszt rezerwacji orlika lub hali oraz limit miejsc. Aplikacja automatycznie dzieli kwotę po równo na pełny skład i wyświetla ją w Szatni.',
                    ],
                    [
                        'question' => 'Gdzie znajdę numer BLIK do opłacenia boiska?',
                        'answer' => 'Numer BLIK gospodarza ustawki oraz Twój status rozliczenia widoczne są w Szatni przy wybranej gierce. Swój numer do szybkich zwrotów możesz zapisać w Ustawieniach.',
                    ],
                ],
            ],
            [
                'id' => 'fair-play',
                'tag' => '03 // FAIR-PLAY',
                'title' => 'Zasady fair-play i punktualność',
                'items' => [
                    [
                        'question' => 'Jak dbamy o punktualność i brak wystawiania składu?',
                        'answer' => 'Na boisku pojawiamy się 10 minut przed startem rezerwacji. Jeśli nie możesz przyjść, wypisz się najwcześniej jak to możliwe, aby Ratownik Składu mógł wejść z rezerwy.',
                    ],
                    [
                        'question' => 'Za co przyznawane są vlepki w Profilu?',
                        'answer' => 'Vlepki takie jak Stały Bywalec, Czyste Konto, Ratownik Składu czy Gospodarz przyznawane są wyłącznie za obecność na zbiórkach, terminowe zrzutki oraz sprawne prowadzenie ustawek.',
                    ],
                ],
            ],
            [
                'id' => 'regulamin',
                'tag' => '04 // REGULAMIN BOISKA',
                'title' => 'Zasady obiektów i prywatność',
                'items' => [
                    [
                        'question' => 'Jakie zasady obowiązują na orlikach i halach?',
                        'answer' => 'Obowiązuje obuwie dopasowane do nawierzchni (turfy/halówki bez metalowych korków), poszanowanie sprzętu oraz zostawienie boiska w porządku po zakończeniu rezerwacji.',
                    ],
                    [
                        'question' => 'Kto widzi moje ustawki prywatne i dane kontaktowe?',
                        'answer' => 'Ustawki prywatne są ukryte na publicznej mapie Rejonu i widoczne tylko dla zaproszonych osób. Twój numer BLIK służy wyłącznie do rozliczeń zrzutek w ramach aktywnej Szatni.',
                    ],
                ],
            ],
        ];

        $this->render('faq', [
            'pageTitle' => 'DoGrywka - Pomoc i FAQ',
            'faqSections' => $faqSections,
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
        ]);
    }
}