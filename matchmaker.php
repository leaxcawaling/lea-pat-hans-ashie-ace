<?php
class Person {
    public $name;
    public $age;
    public $hobbies; // array of strings
    public $favoriteMusic; // string
    public $favoriteFood;  // string
    public $personality;   // string (e.g. "introvert", "extrovert", "ambivert")

    public function __construct($name, $age, $hobbies = [], $favoriteMusic = "", $favoriteFood = "", $personality = "") {
        $this->name = $name;
        $this->age = $age;
        $this->hobbies = $hobbies;
        $this->favoriteMusic = $favoriteMusic;
        $this->favoriteFood = $favoriteFood;
        $this->personality = $personality;
    }
}

class Matchmaker {
    /* 
     * Calculate match percentage based on:
     * - Age difference
     * - Hobby overlap
     * - Similar favorite music
     * - Similar favorite food
     * - Complementary personalities (some combos boost score)
     */
    public static function predictMatch(Person $p1, Person $p2) {
        $score = 0;
        $maxScore = 100;

        // 1. Age difference (max points 25)
        $ageDiff = abs($p1->age - $p2->age);
        // Best if age difference <=5, degrade linearly to zero at 20 or more difference
        $ageScore = 0;
        if ($ageDiff <= 5) {
            $ageScore = 25;
        } elseif ($ageDiff > 5 && $ageDiff < 20) {
            $ageScore = 25 * (20 - $ageDiff) / 15; // linear drop from 25 to 0
        }
        $score += $ageScore;

        // 2. Hobby overlap (max points 30)
        $commonHobbies = array_intersect(
            array_map('strtolower', $p1->hobbies),
            array_map('strtolower', $p2->hobbies)
        );
        $totalHobbies = max(count($p1->hobbies), count($p2->hobbies), 1);
        $hobbyScore = (count($commonHobbies) / $totalHobbies) * 30;
        $score += $hobbyScore;

        // 3. Favorite music match (max 10 points)
        $musicScore = 0;
        if (!empty($p1->favoriteMusic) && !empty($p2->favoriteMusic)) {
            if (strtolower($p1->favoriteMusic) == strtolower($p2->favoriteMusic)) {
                $musicScore = 10;
            }
        }
        $score += $musicScore;

        // 4. Favorite food match (max 10 points)
        $foodScore = 0;
        if (!empty($p1->favoriteFood) && !empty($p2->favoriteFood)) {
            if (strtolower($p1->favoriteFood) == strtolower($p2->favoriteFood)) {
                $foodScore = 10;
            }
        }
        $score += $foodScore;

        // 5. Personality compatibility (max 25 points)
        // Example logic:
        // introvert + extrovert = 20 points (complementary)
        // introvert + introvert = 25 points (similar)
        // extrovert + extrovert = 25 points
        // ambivert with anyone = 22 points
        $personalityScore = 0;
        $p1Pers = strtolower($p1->personality);
        $p2Pers = strtolower($p2->personality);

        $validTypes = ['introvert', 'extrovert', 'ambivert'];

        if (in_array($p1Pers, $validTypes) && in_array($p2Pers, $validTypes)) {
            if ($p1Pers == $p2Pers) {
                $personalityScore = 25;
            } elseif (($p1Pers == 'introvert' && $p2Pers == 'extrovert') || ($p1Pers == 'extrovert' && $p2Pers == 'introvert')) {
                $personalityScore = 20;
            } elseif ($p1Pers == 'ambivert' || $p2Pers == 'ambivert') {
                $personalityScore = 22;
            }
        }
        $score += $personalityScore;

        // Calculate percentage
        $percentage = round(($score / $maxScore) * 100, 2);

        // Return detailed info and percentage
        return [
            "match_percentage" => $percentage,
            "details" => [
                "age_score" => round($ageScore, 2),
                "hobby_score" => round($hobbyScore, 2),
                "music_score" => $musicScore,
                "food_score" => $foodScore,
                "personality_score" => $personalityScore
            ]
        ];
    }
}

// Example usage (you can replace these inputs or integrate with a form)
$person1 = new Person(
    "Alice",
    27,
    ["Reading", "Hiking", "Cooking"],
    "Jazz",
    "Italian",
    "Introvert"
);

$person2 = new Person(
    "Bob",
    29,
    ["Hiking", "Movies", "Cooking"],
    "Jazz",
    "Mexican",
    "Extrovert"
);

$result = Matchmaker::predictMatch($person1, $person2);

echo "Match prediction between {$person1->name} and {$person2->name}:\n";
echo "Match Percentage: {$result['match_percentage']}%\n";
echo "Breakdown:\n";
foreach ($result['details'] as $key => $value) {
    echo "  " . ucfirst(str_replace('_', ' ', $key)) . ": {$value}\n";
}<?php
// (Keep the previous Person and Matchmaker classes here)

// If form submitted - process data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p1 = new Person(
        $_POST['p1_name'],
        (int)$_POST['p1_age'],
        array_map('trim', explode(',', $_POST['p1_hobbies'])),
        $_POST['p1_fav_music'],
        $_POST['p1_fav_food'],
        $_POST['p1_personality']
    );
    $p2 = new Person(
        $_POST['p2_name'],
        (int)$_POST['p2_age'],
        array_map('trim', explode(',', $_POST['p2_hobbies'])),
        $_POST['p2_fav_music'],
        $_POST['p2_fav_food'],
        $_POST['p2_personality']
    );

    $result = Matchmaker::predictMatch($p1, $p2);

    echo "<h2>Match prediction between {$p1->name} and {$p2->name}:</h2>";
    echo "<p><strong>Match Percentage:</strong> {$result['match_percentage']}%</p>";
    echo "<ul>";
    foreach ($result['details'] as $key => $value) {
        echo "<li>" . ucfirst(str_replace('_', ' ', $key)) . ": {$value}</li>";
    }
    echo "</ul>";
}
?>

<form method="POST" style="margin-top: 2em;">
    <h3>Person 1 Info:</h3>
    Name: <input type="text" name="p1_name" required><br>
    Age: <input type="number" name="p1_age" min="0" required><br>
    Hobbies (comma separated): <input type="text" name="p1_hobbies"><br>
    Favorite Music: <input type="text" name="p1_fav_music"><br>
    Favorite Food: <input type="text" name="p1_fav_food"><br>
    Personality:
    <select name="p1_personality">
        <option value="introvert">Introvert</option>
        <option value="extrovert">Extrovert</option>
        <option value="ambivert">Ambivert</option>
    </select><br>

    <h3>Person 2 Info:</h3>
    Name: <input type="text" name="p2_name" required><br>
    Age: <input type="number" name="p2_age" min="0" required><br>
    Hobbies (comma separated): <input type="text" name="p2_hobbies"><br>
    Favorite Music: <input type="text" name="p2_fav_music"><br>
    Favorite Food: <input type="text" name="p2_fav_food"><br>
    Personality:
    <select name="p2_personality">
        <option value="introvert">Introvert</option>
        <option value="extrovert">Extrovert</option>
        <option value="ambivert">Ambivert</option>
    </select><br>

    <button type="submit">Check Match</button>
</form>