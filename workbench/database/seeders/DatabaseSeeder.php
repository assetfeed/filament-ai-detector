<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Workbench\App\Models\Post;
use Workbench\App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Demo', 'email' => 'demo@example.com', 'password' => bcrypt('password')]);

        // Seven blocks: the sample answer (editor-ai-detector/demo/sample-result.json) calls the first four human, the last three AI.
        Post::create([
            'title' => 'Why the harbour town kept its ferry',
            'summary' => "The ferry survived two bridge proposals because the harbour board kept the timetable tied to the fish market.\nResidents say the crossing is slower than a bridge would be, but nobody wants to lose the morning boat.",
            'body' => implode('', array_map(fn ($p) => "<p>{$p}</p>", [
                'My grandfather ran the ticket hut at the harbour for thirty years, and he never once trusted the timetable pinned to its door. He said the boat left when Marta had finished her coffee, and the printed minutes were for visitors.',
                'When the council first talked about a bridge, he laughed so hard he had to sit down on a crate of herring. The river is wide there, the bed is soft, and every spring the ice comes down like a row of broken doors.',
                'I remember the winter the engine failed halfway across. Nobody panicked. Two fishermen rowed out in a skiff, tied a line to the bow, and hauled us in singing something rude about the mayor.',
                'That is the thing about the crossing: it is slow, it is cold, and it has never once felt like a service. It feels like a habit the whole town agreed to keep.',
                'In conclusion, the ferry plays a crucial role in the community, offering numerous benefits that go beyond simple transportation. It is important to note that preserving such heritage ensures a vibrant future for residents and visitors alike.',
                'Furthermore, the ferry fosters a sense of belonging and connection, serving as a vital link that underscores the town\'s commitment to sustainability. Moreover, it stands as a testament to the enduring power of tradition.',
                'Ultimately, the ferry is more than a mode of transport; it is a symbol of resilience, community and shared identity, and a reminder that progress and heritage can coexist harmoniously.',
            ])),
        ]);
        Post::create(['title' => 'hidden', 'body' => '<p>A record the scoped resource hides.</p>']);
    }
}
