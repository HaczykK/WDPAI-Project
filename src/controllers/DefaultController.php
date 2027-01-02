<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\GameParticipant;
use App\Model\Pitch;
use App\Model\Sticker;
use App\Repository\GameParticipantRepository;
use App\Repository\GameRepository;
use App\Repository\StickerRepository;
use App\Service\AuthService;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;

final class DefaultController extends AppController
{
    private const STATUS_MESSAGES = [
        'game_deleted' => 'Ustawka została odwołana i usunięta z bazy danych.',
    ];

    public function __construct(
        private ?AuthService $authService = null,
        private ?StickerRepository $stickerRepository = null,
        private ?GameRepository $gameRepository = null,
        private ?GameParticipantRepository $gameParticipantRepository = null,
    ) {
    }

    public function index(): void
    {
        if (
            $this->authService === null
            || $this->stickerRepository === null
            || $this->gameRepository === null
            || $this->gameParticipantRepository === null
        ) {
            throw new LogicException('Brak zależności bazodanowych dla widoku /home.');
        }

        $user = $this->authService->requireAuthenticated();
        $userId = (int) $user->getId();

        $recentStickers = $this->stickerRepository->findByUserId($userId, 4);
        $totalUserStickers = $this->stickerRepository->countByUserId($userId);

        $userGameRows = $this->gameRepository->findForUser($userId);
        $openPublicRows = $this->gameRepository->findUpcomingPublic(
            onlyAvailable: true,
            includePrivate: false,
        );

        $myGameIds = array_values(array_filter(
            array_map(
                static fn (array $row): int => (int) ($row['game']->getId() ?? 0),
                $userGameRows,
            ),
            static fn (int $id): bool => $id > 0,
        ));
        $myGameIdLookup = array_fill_keys($myGameIds, true);

        $participationMap = $this->gameParticipantRepository->findUserParticipationMap($userId, $myGameIds);

        $totalMyGamesCount = count($userGameRows);
        $myGames = array_map(
            fn (array $row): array => $this->mapGameCard(
                $row['game'],
                $row['pitch'],
                $row['squadCount'],
                $participationMap[(int) ($row['game']->getId() ?? 0)] ?? null,
                true,
            ),
            array_slice($userGameRows, 0, 3),
        );

        $recommendedRows = array_values(array_filter(
            $openPublicRows,
            static fn (array $row): bool => !isset($myGameIdLookup[(int) ($row['game']->getId() ?? 0)]),
        ));
        $totalRecommendedCount = count($recommendedRows);
        $recommendedGames = array_map(
            fn (array $row): array => $this->mapGameCard(
                $row['game'],
                $row['pitch'],
                $row['squadCount'],
                null,
                false,
            ),
            array_slice($recommendedRows, 0, 3),
        );

        $stickers = array_map(
            static fn (Sticker $sticker): array => [
                'icon' => $sticker->getIcon(),
                'name' => $sticker->getName(),
                'shortDesc' => $sticker->getShortDesc(),
            ],
            $recentStickers,
        );

        $statusKey = trim((string) ($_GET['status'] ?? ''));

        $this->render('home', [
            'pageTitle' => 'DoGrywka - Baza',
            'activeNav' => 'home',
            'statusMessage' => self::STATUS_MESSAGES[$statusKey] ?? null,
            'player' => [
                'nickname' => $user->getNickname(),
                'avatarPath' => $user->getAvatarPath(),
                'level' => $user->getLevel(),
                'rank' => $user->getRankTitle(),
                'nextRank' => $user->getNextRankTitle(),
                'currentLevelXp' => $user->getCurrentLevelXp(),
                'xpTarget' => $user->getXpLevelTarget(),
                'remainingXp' => $user->getRemainingXpToNextLevel(),
                'xpPercent' => $user->getXpProgressPercent(),
            ],
            'stickers' => $stickers,
            'totalUserStickers' => $totalUserStickers,
            'myGames' => $myGames,
            'totalMyGamesCount' => $totalMyGamesCount,
            'recommendedGames' => $recommendedGames,
            'totalRecommendedCount' => $totalRecommendedCount,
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
                        'question' => 'Jak działają ustawki prywatne i kto widzi moje dane kontaktowe?',
                        'answer' => 'Ustawki prywatne są oznaczone na mapie Rejonu kłódką 🔒 PRYWATNE (aby było widać zajęty obiekt i by znajomi mogli je łatwo znaleźć), ale dołączenie wymaga podania hasła dostępu od organizatora. Twój numer BLIK służy wyłącznie do rozliczeń zrzutek w aktywnej Szatni.',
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

    /**
     * @return array<string, mixed>
     */
    private function mapGameCard(
        Game $game,
        Pitch $pitch,
        int $squadCount,
        ?string $myStatus,
        bool $isMyGame,
    ): array {
        $gameId = (int) $game->getId();
        $limit = $game->getPlayersLimit();
        $remaining = max(0, $limit - $squadCount);
        $startsAt = $game->getStartsAtDateTime();
        $costPerPerson = $game->getCostPerPerson();
        $isJoined = $isMyGame || $myStatus === GameParticipant::STATUS_SQUAD || $myStatus === GameParticipant::STATUS_BENCH;

        $slotsStatus = match (true) {
            $remaining === 0 => 'Komplet',
            $remaining === 1 => 'Ostatnie miejsce',
            default => 'Brak ' . $remaining,
        };

        $actionLabel = match (true) {
            $isMyGame => 'Wejdź do Szatni',
            $remaining === 0 => 'Zobacz skład',
            default => 'Dołącz do gry',
        };

        return [
            'id' => $gameId,
            'title' => $game->getTitle(),
            'sportLabel' => $game->getSportLabel(),
            'isPrivate' => $game->isPrivate(),
            'datetimeAttr' => $startsAt?->format('Y-m-d\TH:i') ?? '',
            'timeLabel' => $this->formatGameTime($startsAt),
            'slotsRatio' => $squadCount . '/' . $limit,
            'slotsStatus' => $slotsStatus,
            'address' => $pitch->getFullAddress(),
            'costPerPerson' => $costPerPerson,
            'costLabel' => $costPerPerson > 0 ? $costPerPerson . ' PLN' : '0 PLN',
            'myStatus' => $myStatus,
            'isJoined' => $isJoined,
            'actionUrl' => $isMyGame ? '/locker-room?game=' . $gameId : '/game/' . $gameId,
            'actionLabel' => $actionLabel,
        ];
    }

    private function formatGameTime(?DateTimeImmutable $startsAt): string
    {
        if ($startsAt === null) {
            return 'Termin wkrótce';
        }

        $timezone = new DateTimeZone('Europe/Warsaw');
        $today = (new DateTimeImmutable('today', $timezone))->format('Y-m-d');
        $tomorrow = (new DateTimeImmutable('tomorrow', $timezone))->format('Y-m-d');
        $dateKey = $startsAt->format('Y-m-d');

        $suffix = match ($dateKey) {
            $today => ' Dziś',
            $tomorrow => ' Jutro',
            default => '',
        };

        return $startsAt->format('d.m, H:i') . $suffix;
    }
}
