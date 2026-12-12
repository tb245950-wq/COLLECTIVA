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

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
                ->where('contactPersons', []),
            );

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('contactPersons', []));
    }

    public function test_contact_persons_are_shared_only_after_explicit_approval(): void
    {
        Event::factory()->published()->create(['year' => 2027]);
        $approved = config('collectiva.contact_persons');
        config(['collectiva.contact_persons_published' => true]);

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
                ->has('contactPersons', count($approved)),
            );
    }
}
