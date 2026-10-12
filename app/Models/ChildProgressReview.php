<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildProgressReview extends Model
{
    use HasFactory;

    public const ASSESSMENT_STATUSES = [
        'beginning' => 'Beginning',
        'developing' => 'Developing',
        'secure' => 'Secure',
    ];

    public const TERMLY_AREAS = [
        'communication_language' => [
            'number' => 1, 'label' => 'Communication & Language', 'tone' => 'green', 'icon' => 'fa-regular fa-comment-dots',
            'criteria' => [
                'understands_responds' => 'Understands and responds to communication',
                'expresses_needs' => 'Expresses needs, ideas and feelings',
            ],
        ],
        'personal_social_emotional' => [
            'number' => 2, 'label' => 'Personal, Social & Emotional Development', 'tone' => 'pink', 'icon' => 'fa-regular fa-heart',
            'criteria' => [
                'manages_emotions' => 'Manages emotions and behaviour',
                'positive_relationships' => 'Builds positive relationships',
            ],
        ],
        'physical_development' => [
            'number' => 3, 'label' => 'Physical Development', 'tone' => 'blue', 'icon' => 'fa-solid fa-person-running',
            'criteria' => [
                'gross_motor' => 'Develops gross motor skills',
                'fine_motor' => 'Develops fine motor control',
            ],
        ],
        'literacy' => [
            'number' => 4, 'label' => 'Literacy', 'tone' => 'purple', 'icon' => 'fa-solid fa-book-open',
            'criteria' => [
                'books_stories' => 'Shows interest in books and stories',
                'mark_making' => 'Develops early mark making and writing',
            ],
        ],
        'mathematics' => [
            'number' => 5, 'label' => 'Mathematics', 'tone' => 'orange', 'icon' => 'fa-solid fa-calculator',
            'criteria' => [
                'number_awareness' => 'Develops number awareness',
                'shape_space_measure' => 'Explores shape, space and measure',
            ],
        ],
        'understanding_world' => [
            'number' => 6, 'label' => 'Understanding the World', 'tone' => 'teal', 'icon' => 'fa-solid fa-earth-europe',
            'criteria' => [
                'environment' => 'Explores the environment',
                'people_communities' => 'Learns about people and communities',
            ],
        ],
        'expressive_arts_design' => [
            'number' => 7, 'label' => 'Expressive Arts & Design', 'tone' => 'yellow', 'icon' => 'fa-solid fa-palette',
            'criteria' => [
                'creative_materials' => 'Explores creative materials',
                'imagination' => 'Uses imagination and creativity',
            ],
        ],
        'effective_learning' => [
            'number' => 8, 'label' => 'Characteristics of Effective Learning', 'tone' => 'indigo', 'icon' => 'fa-solid fa-star',
            'criteria' => [
                'curiosity' => 'Curiosity and exploration',
                'persistence' => 'Persistence and engagement',
            ],
        ],
    ];

    public const TWENTY_SEVEN_SECTIONS = [
        'all_about_me' => ['number' => 1, 'label' => 'All About Me & My Family', 'hint' => 'My family, interests, routines and what is important to me', 'parent_voice' => true],
        'personal_social_emotional' => ['number' => 2, 'label' => 'Personal, Social & Emotional Development', 'hint' => 'Building relationships, self-regulation and managing self', 'parent_voice' => true],
        'play_and_learn' => ['number' => 3, 'label' => 'How I Like to Play & Learn', 'hint' => 'My likes, dislikes, interests and how I learn best', 'parent_voice' => true],
        'how_i_communicate' => ['number' => 4, 'label' => 'How I Communicate', 'hint' => 'Words, sounds, gestures, needs, feelings and interaction', 'parent_voice' => false],
        'communication_language' => ['number' => 5, 'label' => 'My Communication & Language', 'hint' => 'Listening, attention, understanding and speaking', 'parent_voice' => true],
        'physical_development' => ['number' => 6, 'label' => 'My Physical Development', 'hint' => 'Gross motor skills and fine motor skills', 'parent_voice' => true],
    ];

    protected $fillable = [
        'nursery_id', 'child_id', 'reviewer_id', 'key_person_id', 'review_type', 'term',
        'review_date', 'next_review_due', 'provided_to_parent_on', 'status', 'assessment_data',
        'review_data', 'photo_path', 'summary', 'strengths', 'development_needs', 'parent_comments',
    ];

    protected $casts = [
        'review_date' => 'date',
        'next_review_due' => 'date',
        'provided_to_parent_on' => 'date',
        'assessment_data' => 'array',
        'review_data' => 'array',
    ];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function child() { return $this->belongsTo(Child::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function keyPerson() { return $this->belongsTo(User::class, 'key_person_id'); }

    public function assessmentCompletion(): array
    {
        $total = collect(self::TERMLY_AREAS)->sum(fn ($area) => count($area['criteria']));
        $completed = 0;
        foreach (self::TERMLY_AREAS as $areaKey => $area) {
            foreach (array_keys($area['criteria']) as $criterionKey) {
                if (isset(self::ASSESSMENT_STATUSES[data_get($this->assessment_data, $areaKey . '.' . $criterionKey)])) {
                    $completed++;
                }
            }
        }

        return ['completed' => $completed, 'total' => $total, 'percent' => $total ? (int) round(($completed / $total) * 100) : 0];
    }
}
