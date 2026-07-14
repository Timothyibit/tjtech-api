<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;
use App\Models\Article;
use Illuminate\Support\Str;

class ImportMarkdownBlogs extends Command
{
    // The command you will type in the terminal
    protected $signature = 'import:blogs';
    protected $description = 'Import Nuxt Content markdown files into the PostgreSQL articles table';

    public function handle()
    {
        $folderPath = storage_path('app/blog-imports');

        if (!File::exists($folderPath)) {
            $this->error("Please create the folder: storage/app/blog-imports and put your .md files inside.");
            return;
        }

        $files = File::files($folderPath);

        if (empty($files)) {
            $this->info("No markdown files found in $folderPath");
            return;
        }

        foreach ($files as $file) {
            $content = $file->getContents();
            
            // Split the file into Frontmatter (YAML) and Body (Markdown)
            $parts = explode('---', $content, 3);

            if (count($parts) < 3) {
                $this->warn("Skipping {$file->getFilename()} - No valid YAML frontmatter found.");
                continue;
            }

            try {
                // Parse the YAML header
                $frontmatter = Yaml::parse($parts[1]);
                $markdownBody = trim($parts[2]);

                $title = $frontmatter['title'] ?? Str::title(str_replace('.md', '', $file->getFilename()));

                // Map Nuxt Content Frontmatter formats to our new Laravel JSON columns
                $image = isset($frontmatter['image']['src']) ? ['src' => $frontmatter['image']['src']] : null;
                $badge = isset($frontmatter['badge']['label']) ? ['label' => $frontmatter['badge']['label']] : null;

                $authors = [];
                if (isset($frontmatter['authors']) && is_array($frontmatter['authors'])) {
                    foreach ($frontmatter['authors'] as $author) {
                        $authors[] = [
                            'name' => $author['name'] ?? '',
                            'to' => $author['to'] ?? '#',
                            'avatar' => isset($author['avatar']['src']) ? ['src' => $author['avatar']['src']] : null,
                        ];
                    }
                }

                // Insert into PostgreSQL
                Article::create([
                    'user_id' => 1, // Assumes user ID 1 is the primary Admin
                    'title' => $title,
                    'slug' => Str::slug($title) . '-' . uniqid(),
                    'excerpt' => $frontmatter['description'] ?? '',
                    'content' => $markdownBody,
                    'status' => 'published',
                    'published_at' => isset($frontmatter['date']) ? date('Y-m-d H:i:s', strtotime($frontmatter['date'])) : now(),
                    'image' => $image,
                    'authors' => $authors,
                    'badge' => $badge,
                ]);

                $this->info("Successfully imported: {$title}");

            } catch (\Exception $e) {
                $this->error("Failed to parse {$file->getFilename()}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info("All blogs imported successfully! You can now safely delete the /blog-imports folder.");
    }
}