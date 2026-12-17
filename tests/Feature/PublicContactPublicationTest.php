<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicContactPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_contact_persons_stay_unpublished_until_operator_approval(): void
    {
        Event::factory()->published()->create(['year' => 2027]);
        config(['collectiva.contact_persons' => [['name' => 'Unapproved']]]);
        $approved = config('collectiva.public_admin_contacts');

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
                ->where('contactPersons', $approved),
            );

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('contactPersons', $approved));
    }

    public function test_publication_flag_cannot_expose_unapproved_contact_data(): void
    {
        Event::factory()->published()->create(['year' => 2027]);
        config(['collectiva.contact_persons_published' => true]);

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
                ->where('contactPersons', config('collectiva.public_admin_contacts')),
            );
    }
}
