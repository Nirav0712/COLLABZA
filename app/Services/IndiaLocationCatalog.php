<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;

/**
 * Maintainable India-wide State, Union Territory, and City/District Master Dataset.
 *
 * Source & Governance:
 * - Covers India (country IN), all 28 States, and all 8 Union Territories (ISO 3166-2:IN).
 * - Cities/District headquarters are normalized by lowercase ASCII slug scoped to parent state.
 * - Strictly idempotent: inserts only missing nodes with `is_active = 1, is_acquired = 0` so
 *   existing IDs, profiles, and Superadmin acquisition statuses (`is_acquired`) are never overwritten.
 * - To extend in future: append state/city tuples below and run `IndiaLocationCatalog::syncInto($pdo)`.
 */
final class IndiaLocationCatalog
{
    /**
     * @return array<int, array{code: string, name: string, cities: array<int, string>}>
     */
    public static function statesAndCities(): array
    {
        return [
            ['code' => 'AP', 'name' => 'Andhra Pradesh', 'cities' => ['Visakhapatnam', 'Vijayawada', 'Guntur', 'Nellore', 'Kurnool', 'Rajahmundry', 'Tirupati', 'Kakinada', 'Kadapa', 'Anantapur', 'Eluru', 'Ongole']],
            ['code' => 'AR', 'name' => 'Arunachal Pradesh', 'cities' => ['Itanagar', 'Naharlagun', 'Pasighat', 'Tawang', 'Ziro', 'Bomdila']],
            ['code' => 'AS', 'name' => 'Assam', 'cities' => ['Guwahati', 'Silchar', 'Dibrugarh', 'Jorhat', 'Nagaon', 'Tinsukia', 'Tezpur', 'Bongaigaon']],
            ['code' => 'BR', 'name' => 'Bihar', 'cities' => ['Patna', 'Gaya', 'Bhagalpur', 'Muzaffarpur', 'Purnia', 'Darbhanga', 'Bihar Sharif', 'Arrah', 'Begusarai', 'Katihar']],
            ['code' => 'CG', 'name' => 'Chhattisgarh', 'cities' => ['Raipur', 'Bhilai', 'Bilaspur', 'Korba', 'Durg', 'Rajnandgaon', 'Raigarh', 'Jagdalpur']],
            ['code' => 'GA', 'name' => 'Goa', 'cities' => ['Panaji', 'Margao', 'Vasco da Gama', 'Mapusa', 'Ponda']],
            ['code' => 'GJ', 'name' => 'Gujarat', 'cities' => ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Gandhinagar', 'Bhavnagar', 'Jamnagar', 'Junagadh', 'Anand', 'Nadiad', 'Bharuch', 'Valsad', 'Navsari', 'Mehsana', 'Morbi', 'Surendranagar', 'Porbandar', 'Amreli', 'Palanpur', 'Godhra', 'Dahod', 'Botad', 'Patan', 'Deesa', 'Veraval', 'Bhuj', 'Gandhidham', 'Vapi', 'Ankleshwar', 'Himatnagar', 'Modasa', 'Vyara', 'Chhota Udaipur', 'Rajpipla', 'Kalol']],
            ['code' => 'HR', 'name' => 'Haryana', 'cities' => ['Gurugram', 'Faridabad', 'Panipat', 'Ambala', 'Karnal', 'Hisar', 'Rohtak', 'Sonipat', 'Panchkula', 'Yamunanagar']],
            ['code' => 'HP', 'name' => 'Himachal Pradesh', 'cities' => ['Shimla', 'Dharamshala', 'Solan', 'Mandi', 'Kullu', 'Manali', 'Baddi', 'Hamirpur']],
            ['code' => 'JH', 'name' => 'Jharkhand', 'cities' => ['Ranchi', 'Jamshedpur', 'Dhanbad', 'Bokaro', 'Deoghar', 'Hazaribagh', 'Giridih']],
            ['code' => 'KA', 'name' => 'Karnataka', 'cities' => ['Bengaluru', 'Mysuru', 'Mangaluru', 'Hubballi', 'Dharwad', 'Belagavi', 'Kalaburagi', 'Davanagere', 'Ballari', 'Shivamogga', 'Udupi', 'Tumakuru']],
            ['code' => 'KL', 'name' => 'Kerala', 'cities' => ['Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Thrissur', 'Kollam', 'Alappuzha', 'Kannur', 'Kottayam', 'Palakkad']],
            ['code' => 'MP', 'name' => 'Madhya Pradesh', 'cities' => ['Indore', 'Bhopal', 'Jabalpur', 'Gwalior', 'Ujjain', 'Sagar', 'Dewas', 'Satna', 'Ratlam', 'Rewa']],
            ['code' => 'MH', 'name' => 'Maharashtra', 'cities' => ['Mumbai', 'Pune', 'Nagpur', 'Thane', 'Nashik', 'Chhatrapati Sambhajinagar', 'Solapur', 'Kolhapur', 'Amravati', 'Navi Mumbai', 'Sangli', 'Jalgaon', 'Akola', 'Ahmednagar']],
            ['code' => 'MN', 'name' => 'Manipur', 'cities' => ['Imphal', 'Thoubal', 'Bishnupur', 'Churachandpur']],
            ['code' => 'ML', 'name' => 'Meghalaya', 'cities' => ['Shillong', 'Tura', 'Jowai', 'Nongpoh']],
            ['code' => 'MZ', 'name' => 'Mizoram', 'cities' => ['Aizawl', 'Lunglei', 'Champhai', 'Serchhip']],
            ['code' => 'NL', 'name' => 'Nagaland', 'cities' => ['Kohima', 'Dimapur', 'Mokokchung', 'Tuensang']],
            ['code' => 'OD', 'name' => 'Odisha', 'cities' => ['Bhubaneswar', 'Cuttack', 'Rourkela', 'Berhampur', 'Sambalpur', 'Puri', 'Balasore']],
            ['code' => 'PB', 'name' => 'Punjab', 'cities' => ['Ludhiana', 'Amritsar', 'Jalandhar', 'Patiala', 'Bathinda', 'Mohali', 'Hoshiarpur', 'Pathankot']],
            ['code' => 'RJ', 'name' => 'Rajasthan', 'cities' => ['Jaipur', 'Jodhpur', 'Udaipur', 'Kota', 'Bikaner', 'Ajmer', 'Bhilwara', 'Alwar', 'Sikar', 'Bharatpur', 'Pali']],
            ['code' => 'SK', 'name' => 'Sikkim', 'cities' => ['Gangtok', 'Namchi', 'Gyalshing', 'Mangan']],
            ['code' => 'TN', 'name' => 'Tamil Nadu', 'cities' => ['Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli', 'Salem', 'Tirunelveli', 'Erode', 'Vellore', 'Thoothukudi', 'Thanjavur', 'Hosur']],
            ['code' => 'TS', 'name' => 'Telangana', 'cities' => ['Hyderabad', 'Warangal', 'Nizamabad', 'Karimnagar', 'Khammam', 'Ramagundam', 'Secunderabad']],
            ['code' => 'TR', 'name' => 'Tripura', 'cities' => ['Agartala', 'Udaipur Tripura', 'Dharmanagar', 'Kailasahar']],
            ['code' => 'UP', 'name' => 'Uttar Pradesh', 'cities' => ['Lucknow', 'Kanpur', 'Noida', 'Greater Noida', 'Ghaziabad', 'Varanasi', 'Agra', 'Prayagraj', 'Meerut', 'Bareilly', 'Aligarh', 'Moradabad', 'Gorakhpur', 'Jhansi', 'Mathura', 'Ayodhya']],
            ['code' => 'UK', 'name' => 'Uttarakhand', 'cities' => ['Dehradun', 'Haridwar', 'Rishikesh', 'Haldwani', 'Roorkee', 'Rudrapur', 'Nainital']],
            ['code' => 'WB', 'name' => 'West Bengal', 'cities' => ['Kolkata', 'Howrah', 'Siliguri', 'Durgapur', 'Asansol', 'Kharagpur', 'Darjeeling', 'Haldia']],
            // 8 Union Territories
            ['code' => 'AN', 'name' => 'Andaman and Nicobar Islands', 'cities' => ['Sri Vijaya Puram', 'Diglipur', 'Car Nicobar']],
            ['code' => 'CH', 'name' => 'Chandigarh', 'cities' => ['Chandigarh']],
            ['code' => 'DH', 'name' => 'Dadra and Nagar Haveli and Daman and Diu', 'cities' => ['Daman', 'Diu', 'Silvassa']],
            ['code' => 'DL', 'name' => 'Delhi', 'cities' => ['New Delhi', 'North Delhi', 'South Delhi', 'East Delhi', 'West Delhi', 'Central Delhi', 'Dwarka', 'Rohini']],
            ['code' => 'JK', 'name' => 'Jammu and Kashmir', 'cities' => ['Srinagar', 'Jammu', 'Anantnag', 'Baramulla', 'Udhampur', 'Kathua']],
            ['code' => 'LA', 'name' => 'Ladakh', 'cities' => ['Leh', 'Kargil']],
            ['code' => 'LD', 'name' => 'Lakshadweep', 'cities' => ['Kavaratti', 'Agatti', 'Minicoy']],
            ['code' => 'PY', 'name' => 'Puducherry', 'cities' => ['Puducherry', 'Karaikal', 'Mahe', 'Yanam']],
        ];
    }

    /**
     * @return array{states_added: int, cities_added: int, total_states: int, total_cities: int}
     */
    public static function syncInto(PDO $pdo): array
    {
        $pdo->exec(
            "INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`)
             VALUES (NULL, 'country', 'India', 'india', 'IN', 1, 0)"
        );
        $indiaId = (int) $pdo->query("SELECT `id` FROM `locations` WHERE `type` = 'country' AND `slug` = 'india' LIMIT 1")->fetchColumn();

        $findState = $pdo->prepare("SELECT `id` FROM `locations` WHERE `parent_id` = :pid AND `type` = 'state' AND `slug` = :slug LIMIT 1");
        $insState = $pdo->prepare("INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES (:pid, 'state', :n, :s, :c, 1, 0)");
        $insCity = $pdo->prepare("INSERT IGNORE INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`, `is_acquired`) VALUES (:pid, 'city', :n, :s, NULL, 1, 0)");

        $statesAdded = 0;
        $citiesAdded = 0;

        foreach (self::statesAndCities() as $state) {
            $sName = trim((string) $state['name']);
            $sSlug = Sanitizer::slug($sName);
            $sCode = trim((string) $state['code']);

            $findState->execute([':pid' => $indiaId, ':slug' => $sSlug]);
            $stateId = (int) $findState->fetchColumn();
            if ($stateId <= 0) {
                $insState->execute([
                    ':pid' => $indiaId,
                    ':n' => $sName,
                    ':s' => $sSlug,
                    ':c' => $sCode,
                ]);
                $statesAdded += $insState->rowCount() > 0 ? 1 : 0;
                $findState->execute([':pid' => $indiaId, ':slug' => $sSlug]);
                $stateId = (int) $findState->fetchColumn();
            }

            if ($stateId <= 0) {
                continue;
            }

            foreach ($state['cities'] as $cityName) {
                $cName = trim((string) $cityName);
                $cSlug = Sanitizer::slug($cName);
                if ($cName === '' || $cSlug === '') {
                    continue;
                }
                $insCity->execute([
                    ':pid' => $stateId,
                    ':n' => $cName,
                    ':s' => $cSlug,
                ]);
                if ($insCity->rowCount() > 0) {
                    $citiesAdded++;
                }
            }
        }

        $totalStates = (int) $pdo->query("SELECT COUNT(*) FROM `locations` WHERE `type` = 'state' AND `parent_id` = {$indiaId}")->fetchColumn();
        $totalCities = (int) $pdo->query("SELECT COUNT(*) FROM `locations` c INNER JOIN `locations` s ON s.`id` = c.`parent_id` WHERE c.`type` = 'city' AND s.`parent_id` = {$indiaId}")->fetchColumn();

        return [
            'states_added' => $statesAdded,
            'cities_added' => $citiesAdded,
            'total_states' => $totalStates,
            'total_cities' => $totalCities,
        ];
    }
}
