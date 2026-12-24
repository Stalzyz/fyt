<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\GymReview;
use App\Models\GymReviewSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GymReviewsTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeOwner(string $email): User
    {
        return User::create([
            'name' => 'Apex Gym',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'type' => 'owner',
            'parent_id' => 1,
            'is_active' => 1,
        ]);
    }

    public function test_owner_can_configure_review_studio_and_download_qr(): void
    {
        $owner = $this->makeOwner('review.owner.' . uniqid() . '@example.com');

        $this->actingAs($owner)
            ->get(route('gym.reviews.index'))
            ->assertOk()
            ->assertSee('BENGRID Review Studio');

        $slug = 'apex-gym-' . uniqid();
        $this->actingAs($owner)
            ->post(route('gym.reviews.settings.update'), [
                'slug' => $slug,
                'is_enabled' => '1',
                'google_place_id' => 'ChIJTEST12345',
                'headline' => 'Rate Your Workout at Apex Gym',
                'subheadline' => 'Takes 20 seconds',
                'allow_photo_upload' => '1',
                'allow_ai_drafts' => '1',
                'q_label' => ['Which class did you join?', 'What did you enjoy most?'],
                'q_type' => ['chips', 'chips'],
                'q_options' => ['CrossFit, Strength', 'Coaches, Cleanliness'],
            ])
            ->assertRedirect(route('gym.reviews.index'));

        $setting = GymReviewSetting::where('parent_id', $owner->id)->firstOrFail();
        $this->assertSame($slug, $setting->slug);
        $this->assertSame('https://search.google.com/local/writereview?placeid=ChIJTEST12345', $setting->resolvedGoogleReviewUrl());

        $this->actingAs($owner)
            ->get(route('gym.reviews.qr'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_all_ratings_receive_same_google_option_with_english_and_tamil_drafts(): void
    {
        $owner = $this->makeOwner('review.policy.' . uniqid() . '@example.com');
        $setting = GymReviewSetting::forTenant($owner->id);
        $setting->update(['google_review_url' => 'https://g.page/r/APEXGYM/review']);

        // Visit page increments analytics
        $this->get(route('gym.review.public.show', ['slug' => $setting->slug]))
            ->assertOk()
            ->assertSee('BENGRID Review Studio');
        $this->assertSame(1, $setting->fresh()->page_visits);

        // English & Tamil draft generation
        $this->postJson(route('gym.review.public.drafts', ['slug' => $setting->slug]), [
            'rating' => 5,
            'language' => 'en',
            'tone' => 'warm',
            'answers' => ['Program' => 'Strength Training'],
        ])->assertOk()->assertJsonCount(3, 'drafts')->assertJsonPath('language', 'en');

        $this->postJson(route('gym.review.public.drafts', ['slug' => $setting->slug]), [
            'rating' => 5,
            'language' => 'ta',
            'tone' => 'natural',
            'answers' => ['Program' => 'Strength Training'],
        ])->assertOk()->assertJsonCount(3, 'drafts')->assertJsonPath('language', 'ta');

        $this->assertSame(2, $setting->fresh()->drafts_generated);

        // Google Policy Safeguard: BOTH 5-star and 2-star get the exact same Google review URL (no gating)
        $fiveStar = $this->postJson(route('gym.review.public.submit', ['slug' => $setting->slug]), [
            'rating' => 5,
            'reviewer_name' => 'Karthik',
            'review_text' => 'Clean gym, awesome coaches, and smooth biometric entry.',
        ]);
        $fiveStar->assertOk()
            ->assertJsonPath('routing', 'google_open')
            ->assertJsonPath('google_review_url', 'https://g.page/r/APEXGYM/review');

        $twoStar = $this->postJson(route('gym.review.public.submit', ['slug' => $setting->slug]), [
            'rating' => 2,
            'reviewer_name' => 'Priya',
            'review_text' => 'AC near the squat rack was not cooling well this morning.',
            'notify_manager' => true,
        ]);
        $twoStar->assertOk()
            ->assertJsonPath('routing', 'google_open')
            ->assertJsonPath('google_review_url', 'https://g.page/r/APEXGYM/review');

        // Voluntary manager follow-up creates notification
        $this->assertTrue(
            AppNotification::where('parent_id', $owner->id)
                ->where('category', 'gym_feedback')
                ->exists()
        );

        // Privacy control: owner can purge submitted questionnaire data
        $this->actingAs($owner)
            ->delete(route('gym.reviews.purge'))
            ->assertRedirect();
        $this->assertSame(0, GymReview::where('parent_id', $owner->id)->count());
    }

    public function test_public_free_review_studio_lead_magnet_and_landing_section(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('BENGRID REVIEW STUDIO');

        $this->get(route('review.studio.index'))
            ->assertOk()
            ->assertSee('BENGRID Review Studio')
            ->assertSee('bengrid-favicon.png')
            ->assertSee('review-studio-og.jpg')
            ->assertDontSee('Try the AI Review Generator Live')
            ->assertDontSee('(Optional)');

        // Google Review URL is mandatory on /review-studio/create
        $this->postJson(route('review.studio.create'), [
            'gym_name' => 'Missing Link Gym',
        ])->assertStatus(422);

        // Create free shareable gym review page without login (with location + local SEO keywords)
        $gymName = 'Titan Barbell ' . uniqid();
        $createRes = $this->postJson(route('review.studio.create'), [
            'gym_name' => $gymName,
            'gym_location' => 'RS Puram, Coimbatore',
            'seo_keywords' => 'personal trainer, strength training, unisex gym',
            'google_review_url' => 'https://g.page/r/TITANBARBELL/review',
            'default_language' => 'en',
        ]);
        $createRes->assertOk()->assertJsonPath('ok', true);

        $slug = $createRes->json('slug');
        $draftRes = $this->postJson(route('gym.review.public.drafts', ['slug' => $slug]), [
            'language' => 'en',
            'tone' => 'natural',
            'answers' => ['Highlight' => 'Clean racks and supportive coaches'],
        ]);
        $draftRes->assertOk()->assertJsonCount(3, 'drafts');
        $drafts = $draftRes->json('drafts');
        $this->assertCount(3, array_unique($drafts));
        $this->assertStringContainsString($gymName, $drafts[0]);
        $this->assertStringContainsString('RS Puram, Coimbatore', $drafts[0]);
        $this->get(route('gym.review.public.show', ['slug' => $slug]))
            ->assertOk()
            ->assertSee('bengrid-favicon.png')
            ->assertDontSee('starRow')
            ->assertDontSee('(Optional)');

        // Public submit works cleanly without rating (member rates on Google)
        $this->postJson(route('gym.review.public.submit', ['slug' => $slug]), [
            'review_text' => 'Clean gym with helpful coaches and great equipment.',
        ])->assertOk()->assertJsonPath('google_review_url', 'https://g.page/r/TITANBARBELL/review');

        $this->get(route('review.studio.qr', ['slug' => $slug]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('SHARE YOUR EXPERIENCE', false);

        // Security: reject untrusted non-Google redirect URL
        $this->postJson(route('review.studio.create'), [
            'gym_name' => 'Phish Gym',
            'google_review_url' => 'https://evil-phishing-example.com/steal',
        ])->assertStatus(422);

        // Failproof: accept schemeless g.page link & share.google link (auto-normalized to https://)
        $this->postJson(route('review.studio.create'), [
            'gym_name' => 'Auto HTTPS Gym ' . uniqid(),
            'google_review_url' => 'g.page/r/AUTOHTTPS/review',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->postJson(route('review.studio.create'), [
            'gym_name' => 'Share Google Gym ' . uniqid(),
            'google_review_url' => 'https://share.google/abc123XYZ',
        ])->assertOk()->assertJsonPath('ok', true);

        // Security: Trainee cannot access owner's /app/reviews dashboard
        $owner = $this->makeOwner('owner.guard.' . uniqid() . '@example.com');
        $trainee = User::create([
            'name' => 'Demo Member',
            'email' => 'member.blocked.' . uniqid() . '@example.com',
            'password' => Hash::make('Password123!'),
            'type' => 'trainee',
            'parent_id' => $owner->id,
            'is_active' => 1,
        ]);
        $this->actingAs($trainee)
            ->get(route('gym.reviews.index'))
            ->assertForbidden();
    }
}
