<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\StoreBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStoreBankAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_store_bank_accounts(): void
    {
        Admin::factory()->create();
        $account = StoreBankAccount::factory()->create();

        $this->get(route('admin.store-bank-accounts.create'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.store-bank-accounts.store'), [])
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.store-bank-accounts.update', $account), [])
            ->assertRedirect(route('admin.login'));

        $this->delete(route('admin.store-bank-accounts.destroy', $account))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_store_bank_accounts_on_the_store_page(): void
    {
        $admin = Admin::factory()->create();
        StoreBankAccount::factory()->create([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Serba Jaya',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.store.edit'))
            ->assertOk()
            ->assertSee('BCA')
            ->assertSee('1234567890')
            ->assertSee('Serba Jaya')
            ->assertSee('Hapus rekening ini?', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_admin_can_create_a_store_bank_account_with_a_resized_logo(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.store-bank-accounts.store'), $this->payload([
                'account_number' => '123 456 7890',
                'logo' => UploadedFile::fake()->image('bca.png', 800, 400),
            ]))
            ->assertRedirect(route('admin.store.edit'));

        $account = StoreBankAccount::query()->first();
        $this->assertInstanceOf(StoreBankAccount::class, $account);
        $this->assertSame('BCA', $account->bank_name);
        $this->assertSame('1234567890', $account->account_number);
        $this->assertSame('Serba Jaya', $account->account_name);
        $this->assertSame('public', $account->logo_disk);
        $this->assertNotNull($account->logo_path);
        $this->assertStringStartsWith('images/store-banks/'.$account->id.'/', $account->logo_path);
        Storage::disk('public')->assertExists($account->logo_path);

        $size = getimagesizefromstring((string) Storage::disk('public')->get($account->logo_path));
        $this->assertIsArray($size);
        $this->assertSame(480, $size[0]);
        $this->assertSame(240, $size[1]);
    }

    public function test_admin_can_create_a_second_store_bank_account(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        StoreBankAccount::factory()->create(['account_number' => '1111111111']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.store-bank-accounts.store'), $this->payload([
                'bank_name' => 'Mandiri',
                'account_number' => '2222222222',
                'logo' => UploadedFile::fake()->image('mandiri.png', 200, 80),
            ]))
            ->assertRedirect(route('admin.store.edit'));

        $this->assertSame(2, StoreBankAccount::query()->count());
        $this->assertSame('Mandiri', StoreBankAccount::query()->where('account_number', '2222222222')->value('bank_name'));
    }

    public function test_create_requires_bank_details_and_a_logo(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.store-bank-accounts.create'))
            ->post(route('admin.store-bank-accounts.store'), [])
            ->assertRedirect(route('admin.store-bank-accounts.create'))
            ->assertSessionHasErrors(['bank_name', 'account_number', 'account_name', 'logo']);
    }

    public function test_account_number_must_contain_only_digits(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.store-bank-accounts.create'))
            ->post(route('admin.store-bank-accounts.store'), $this->payload([
                'account_number' => '12-345',
                'logo' => UploadedFile::fake()->image('bca.png', 200, 80),
            ]))
            ->assertRedirect(route('admin.store-bank-accounts.create'))
            ->assertSessionHasErrors(['account_number']);
    }

    public function test_account_number_must_be_unique(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        StoreBankAccount::factory()->create(['account_number' => '1234567890']);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.store-bank-accounts.create'))
            ->post(route('admin.store-bank-accounts.store'), $this->payload([
                'logo' => UploadedFile::fake()->image('bca.png', 200, 80),
            ]))
            ->assertRedirect(route('admin.store-bank-accounts.create'))
            ->assertSessionHasErrors(['account_number']);
    }

    public function test_admin_can_update_a_store_bank_account_without_replacing_the_logo(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $path = 'images/store-banks/1/old.webp';
        Storage::disk('public')->put($path, 'logo');
        $account = StoreBankAccount::factory()->create([
            'logo_disk' => 'public',
            'logo_path' => $path,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.store-bank-accounts.update', $account), $this->payload([
                'bank_name' => 'Mandiri',
                'account_number' => $account->account_number,
            ]))
            ->assertRedirect(route('admin.store.edit'));

        $account->refresh();
        $this->assertSame('Mandiri', $account->bank_name);
        $this->assertSame($path, $account->logo_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_updating_a_logo_replaces_the_previous_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $oldPath = 'images/store-banks/1/old.webp';
        Storage::disk('public')->put($oldPath, 'logo');
        $account = StoreBankAccount::factory()->create([
            'logo_disk' => 'public',
            'logo_path' => $oldPath,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.store-bank-accounts.update', $account), $this->payload([
                'account_number' => $account->account_number,
                'logo' => UploadedFile::fake()->image('bca.png', 800, 400),
            ]))
            ->assertRedirect(route('admin.store.edit'));

        $account->refresh();
        $this->assertNotSame($oldPath, $account->logo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($account->logo_path);
    }

    public function test_admin_can_delete_a_store_bank_account_and_its_logo(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $path = 'images/store-banks/1/logo.webp';
        Storage::disk('public')->put($path, 'logo');
        $account = StoreBankAccount::factory()->create([
            'logo_disk' => 'public',
            'logo_path' => $path,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.store-bank-accounts.destroy', $account))
            ->assertRedirect(route('admin.store.edit'));

        $this->assertModelMissing($account);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_store_page_escapes_a_bank_name(): void
    {
        $admin = Admin::factory()->create();
        StoreBankAccount::factory()->create([
            'bank_name' => '<script>alert("xss")</script>',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.store.edit'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Serba Jaya',
        ], $overrides);
    }
}
