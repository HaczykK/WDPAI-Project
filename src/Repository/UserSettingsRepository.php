<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\UserSettings;
use PDO;

/**
 * Repozytorium dostępu do tabeli user_settings (preferencje gracza 1:1).
 */
final class UserSettingsRepository
{
    public function __construct(
        private PDO $connection,
    ) {
    }

    public function findByUserId(int $userId): ?UserSettings
    {
        $statement = $this->connection->prepare(
            'SELECT user_id, city, district, sector, search_radius, profile_visibility,
                    blik_number, notify_assistant, notify_match_alarm, notify_blik_pings, updated_at
             FROM user_settings
             WHERE user_id = :user_id
             LIMIT 1',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? UserSettings::fromRow($row) : null;
    }

    public function findOrDefaultByUserId(int $userId): UserSettings
    {
        return $this->findByUserId($userId) ?? UserSettings::defaultsForUser($userId);
    }

    /**
     * Tworzy lub aktualizuje ustawienia gracza w tabeli user_settings.
     */
    public function save(UserSettings $settings): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO user_settings (
                user_id,
                city,
                district,
                sector,
                search_radius,
                profile_visibility,
                blik_number,
                notify_assistant,
                notify_match_alarm,
                notify_blik_pings,
                updated_at
            ) VALUES (
                :user_id,
                :city,
                :district,
                :sector,
                :search_radius,
                :profile_visibility,
                :blik_number,
                :notify_assistant,
                :notify_match_alarm,
                :notify_blik_pings,
                CURRENT_TIMESTAMP
            )
            ON CONFLICT (user_id) DO UPDATE SET
                city = EXCLUDED.city,
                district = EXCLUDED.district,
                sector = EXCLUDED.sector,
                search_radius = EXCLUDED.search_radius,
                profile_visibility = EXCLUDED.profile_visibility,
                blik_number = EXCLUDED.blik_number,
                notify_assistant = EXCLUDED.notify_assistant,
                notify_match_alarm = EXCLUDED.notify_match_alarm,
                notify_blik_pings = EXCLUDED.notify_blik_pings,
                updated_at = CURRENT_TIMESTAMP',
        );

        $blik = $settings->getBlikNumber();

        $statement->bindValue(':user_id', $settings->getUserId(), PDO::PARAM_INT);
        $statement->bindValue(':city', $settings->getCity(), PDO::PARAM_STR);
        $statement->bindValue(':district', $settings->getDistrict(), PDO::PARAM_STR);
        $statement->bindValue(':sector', $settings->getSector(), PDO::PARAM_STR);
        $statement->bindValue(':search_radius', $settings->getSearchRadius(), PDO::PARAM_INT);
        $statement->bindValue(':profile_visibility', $settings->getProfileVisibility(), PDO::PARAM_STR);
        $statement->bindValue(':blik_number', $blik, $blik === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':notify_assistant', $settings->isNotifyAssistant(), PDO::PARAM_BOOL);
        $statement->bindValue(':notify_match_alarm', $settings->isNotifyMatchAlarm(), PDO::PARAM_BOOL);
        $statement->bindValue(':notify_blik_pings', $settings->isNotifyBlikPings(), PDO::PARAM_BOOL);

        $statement->execute();
    }
}
