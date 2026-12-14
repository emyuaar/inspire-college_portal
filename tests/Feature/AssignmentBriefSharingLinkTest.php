<?php

namespace Tests\Feature;

use App\Services\SharePointService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Assignment briefs are OneDrive sharing links. The portal must fetch them itself
 * (Graph /shares) so learners never get a Microsoft sign-in / MFA prompt.
 */
class AssignmentBriefSharingLinkTest extends TestCase
{
    private string $link = 'https://inspirecollegeoflearning-my.sharepoint.com/:b:/p/academic-support/IQTestBriefLink';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Cache::put('ms_graph_token', 'test-token', 3300);
    }

    public function test_recognises_sharepoint_links_only(): void
    {
        $this->assertTrue(SharePointService::isSharingUrl($this->link));
        $this->assertTrue(SharePointService::isSharingUrl('https://inspirecollegeoflearning.sharepoint.com/:w:/s/x/abc'));
        $this->assertFalse(SharePointService::isSharingUrl('http://inspirecollegeoflearning-my.sharepoint.com/x'));
        $this->assertFalse(SharePointService::isSharingUrl('https://evil.example.com/sharepoint.com'));
        $this->assertFalse(SharePointService::isSharingUrl('assignments/briefs/file.pdf'));
        $this->assertFalse(SharePointService::isSharingUrl(null));
    }

    public function test_streams_the_brief_inline_without_microsoft_sign_in(): void
    {
        Http::fake([
            'graph.microsoft.com/v1.0/shares/*' => Http::response([
                'id' => 'ITEM1',
                'name' => 'Unit 1 Assignment Brief.pdf',
                'parentReference' => ['driveId' => 'DRIVE1'],
            ]),
            'graph.microsoft.com/v1.0/drives/DRIVE1/items/ITEM1/content' => Http::response('%PDF-1.4 test', 200, [
                'Content-Type' => 'application/octet-stream',
            ]),
        ]);

        $response = app(SharePointService::class)->streamBySharingUrl($this->link, 'brief.pdf', true);

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        $this->assertSame('%PDF-1.4 test', $body);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('inline; filename="Unit 1 Assignment Brief.pdf"', $response->headers->get('Content-Disposition'));

        $expected = 'u!' . rtrim(strtr(base64_encode($this->link), '+/', '-_'), '=');
        Http::assertSent(fn ($req) => str_contains($req->url(), "/shares/{$expected}/driveItem")
            && $req->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_throws_when_microsoft_refuses_so_the_portal_can_fall_back(): void
    {
        Http::fake([
            'graph.microsoft.com/*' => Http::response(['error' => ['code' => 'accessDenied']], 403),
        ]);

        $this->expectException(\Exception::class);
        app(SharePointService::class)->streamBySharingUrl($this->link);
    }
}
