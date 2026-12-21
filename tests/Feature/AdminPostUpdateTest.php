<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_a_draft_immediately(): void
    {
        [$admin, $category, $post] = $this->createAdminDraft();
        $publishedAt = now()->subMinutes(5)->seconds(0);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), $this->updatePayload($category, [
                'published_at_date' => $publishedAt->format('Y-m-d'),
                'published_at_time' => $publishedAt->format('H:i'),
            ]))
            ->assertRedirect(route('admin.posts.index'));

        $post->refresh();

        $this->assertSame('published', $post->status);
        $this->assertSame($publishedAt->format('Y-m-d H:i'), $post->published_at->format('Y-m-d H:i'));
        $this->assertSame('America/Sao_Paulo', $post->published_at->timezoneName);
        $this->assertTrue($post->published_at->lte(now()));
    }

    public function test_admin_can_schedule_a_draft_for_a_future_date(): void
    {
        [$admin, $category, $post] = $this->createAdminDraft();
        $publishedAt = now()->addDay()->setTime(9, 30, 0);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), $this->updatePayload($category, [
                'published_at_date' => $publishedAt->format('Y-m-d'),
                'published_at_time' => $publishedAt->format('H:i'),
            ]))
            ->assertRedirect(route('admin.posts.index'));

        $post->refresh();

        $this->assertSame('published', $post->status);
        $this->assertSame($publishedAt->format('Y-m-d H:i'), $post->published_at->format('Y-m-d H:i'));
        $this->assertTrue($post->is_awaiting_publication_date);
    }

    public function test_admin_can_change_a_published_post_to_draft(): void
    {
        [$admin, $category, $post] = $this->createAdminDraft();
        $post->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
        $payload = $this->updatePayload($category, ['status' => 'draft']);
        unset($payload['published_at_date'], $payload['published_at_time']);

        $this->actingAs($admin)
            ->put(route('admin.posts.update', $post), $payload)
            ->assertRedirect(route('admin.posts.index'));

        $post->refresh();

        $this->assertSame('draft', $post->status);
        $this->assertNull($post->published_at);
    }

    public function test_publishing_without_a_date_shows_validation_errors_in_the_edit_view(): void
    {
        [$admin, $category, $post] = $this->createAdminDraft();
        $payload = $this->updatePayload($category);
        unset($payload['published_at_date'], $payload['published_at_time']);

        $this->actingAs($admin)
            ->from(route('admin.posts.edit', $post))
            ->put(route('admin.posts.update', $post), $payload)
            ->assertRedirect(route('admin.posts.edit', $post))
            ->assertSessionHasErrors(['published_at_date', 'published_at_time']);

        $this->get(route('admin.posts.edit', $post))
            ->assertOk()
            ->assertSee('invalid-feedback d-block', false);
    }

    private function createAdminDraft(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create([
            'name' => 'Notícias',
            'slug' => 'noticias',
        ]);
        $post = Post::create([
            'title' => 'Post de teste',
            'slug' => 'post-de-teste',
            'excerpt' => 'Resumo do post',
            'content' => 'Conteúdo do post',
            'author_id' => $admin->id,
            'category_id' => $category->id,
            'status' => 'draft',
        ]);

        return [$admin, $category, $post];
    }

    private function updatePayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Post atualizado',
            'excerpt' => 'Resumo atualizado',
            'content' => 'Conteúdo atualizado',
            'category_id' => $category->id,
            'status' => 'published',
            'published_at_date' => now()->addDay()->format('Y-m-d'),
            'published_at_time' => '09:30',
            'tags' => [],
        ], $overrides);
    }
}
