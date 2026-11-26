<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** S3-31 AC: pages, form errors and emails really appear in Arabic and French. */
class TranslatedPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_is_fully_arabic_and_right_to_left(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get('/login')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('تسجيل الدخول')
            ->assertSee('نسيت كلمة المرور؟')
            ->assertDontSee('Forgot password?');
    }

    public function test_form_errors_follow_the_chosen_language(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->from('/register')
            ->post(route('register.store'), [])
            ->assertSessionHasErrors(['email' => 'Le champ e-mail est obligatoire.']);
    }

    public function test_member_pages_use_the_saved_language(): void
    {
        $member = User::factory()->create(['locale' => 'fr']);

        $this->actingAs($member)
            ->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('Ma liste À voir')
            ->assertSee('Votre liste À voir est vide.')
            ->assertDontSee('Your watchlist is empty.');
    }

    public function test_the_password_reset_email_is_sent_in_the_member_language(): void
    {
        Notification::fake();
        $member = User::factory()->create(['locale' => 'ar']);

        $this->post(route('password.email'), ['email' => $member->email]);

        Notification::assertSentTo(
            $member,
            ResetPassword::class,
            fn ($notification, array $channels, $notifiable, ?string $locale) => $locale === 'ar'
        );
    }
}
