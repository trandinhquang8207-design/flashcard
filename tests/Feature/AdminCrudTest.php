<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Category;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_guest_and_regular_user_cannot_access_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $learner = $this->makeUser('user');
        $this->actingAs($learner)->get('/admin')->assertForbidden();
        $this->actingAs($learner)->post('/admin/categories', ['name' => 'Test'])->assertForbidden();
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
        );
    }

    public function test_admin_can_crud_category_deck_and_card_with_image(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');

        // Dashboard renders
        $this->actingAs($admin)->get('/')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Quản trị nội dung');

        // Category create & update
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'DevOps',
            'description' => 'CI/CD và Docker',
        ])->assertRedirect('/admin/categories');

        $category = Category::where('slug', 'devops')->firstOrFail();
        $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name' => 'DevOps & Cloud',
            'slug' => 'devops',
        ])->assertRedirect('/admin/categories');

        // Deck create with image
        $this->actingAs($admin)->post('/admin/decks', [
            'category_id' => $category->id,
            'title' => 'Docker cơ bản',
            'visibility' => 'public',
            'status' => 'published',
            'cover_image' => $this->fakePng('docker.png'),
        ])->assertRedirect('/admin/decks');

        $deck = Deck::where('slug', 'docker-co-ban')->firstOrFail();
        $this->assertNotNull($deck->cover_image);
        Storage::disk('public')->assertExists($deck->cover_image);

        // Category deletion blocked while deck exists
        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Card create, update, delete
        $this->actingAs($admin)->post('/admin/cards', [
            'deck_id' => $deck->id,
            'position' => 1,
            'front_text' => 'Docker Image là gì?',
            'back_text' => 'Mẫu chỉ đọc để tạo container.',
            'front_image' => $this->fakePng('front.png'),
        ])->assertRedirect("/admin/cards?deck={$deck->id}");

        $card = Card::where('deck_id', $deck->id)->firstOrFail();

        // R1-10: Kiểm tra ảnh Flashcard trong database.
        $this->assertDatabaseHas('card_images', [

            'card_id' => $card->id,

            'side' => 'front',

            'mime_type' => 'image/png',

        ]);

        // Kiểm tra mã liên kết ảnh.
        $front = $card->front_image;

        $this->assertStringStartsWith(
            'db:',
            $front
        );

        // Không tạo file mới trong Storage.
        $this->assertSame(
            [],
            Storage::disk('public')->allFiles('cards')
        );

        // Kiểm tra nội dung ảnh trả về.
        $this->get(
            Card::imageUrl($front)
        )
            ->assertOk()
            ->assertContent(
                $this->fakePng('expected.png')->get()
            );

        // Kiểm tra tương thích ảnh Storage cũ.
        $this->assertSame(
            asset('storage/cards/old.jpg'),
            Card::imageUrl('cards/old.jpg')
        );

        $this->actingAs($admin)->put("/admin/cards/{$card->id}", [
            'deck_id' => $deck->id,
            'position' => 2,
            'front_text' => 'Docker Container là gì?',
            'back_text' => 'Thực thể đang chạy của một Image.',
        ])->assertRedirect("/admin/cards?deck={$deck->id}");

        // Kiểm tra khi chỉ sửa nội dung chữ,
        // ảnh hiện tại không bị mất.
        $this->assertSame(
            $front,
            $card->refresh()->front_image
        );

        // Lấy thông tin thẻ đang kiểm thử.
        $fields = $card->only(
            'deck_id',
            'position',
            'front_text',
            'back_text'
        );

        // Thay ảnh mặt trước và thêm ảnh mặt sau.
        $this->put(
            "/admin/cards/{$card->id}",
            $fields + [

                'front_image' => $this->fakePng(
                    'replacement.png'
                ),

                'back_image' => $this->fakePng(
                    'back.png'
                ),

            ]
        )->assertSessionHasNoErrors();

        // Kiểm tra ảnh mặt trước đã thay đổi.
        $this->assertNotSame(
            $front,
            $card->refresh()->front_image
        );

        // Ảnh cũ không còn tồn tại.
        $this->get(
            Card::imageUrl($front)
        )->assertNotFound();

        // Kiểm tra đủ hai ảnh trong database.
        $this->assertDatabaseCount(
            'card_images',
            2
        );

        // Xóa riêng ảnh mặt trước.
        $this->put(
            "/admin/cards/{$card->id}",
            $fields + [

                'remove_front_image' => 1

            ]
        )->assertSessionHasNoErrors();

        // Mặt trước không còn ảnh.
        $this->assertNull(
            $card->refresh()->front_image
        );

        // Kiểm tra bản ghi ảnh đã bị xóa.
        $this->assertDatabaseMissing('card_images', [

            'card_id' => $card->id,

            'side' => 'front',

        ]);

        // Kiểm tra User có thể xem ảnh mặt sau.
        $this->actingAs(
            $this->makeUser()
        )
            ->get(
                Card::imageUrl($card->back_image)
            )
            ->assertOk();

        $this->actingAs($admin)->delete("/admin/cards/{$card->id}")
            ->assertRedirect("/admin/cards?deck={$deck->id}");
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);

        // Kiểm tra ON DELETE CASCADE.
        $this->assertDatabaseMissing('card_images', [

            'card_id' => $card->id

        ]);

        // Deck soft delete
        $this->actingAs($admin)->delete("/admin/decks/{$deck->id}")
            ->assertRedirect('/admin/decks');
        $this->assertSoftDeleted('decks', ['id' => $deck->id]);
    }
}
