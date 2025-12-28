<?php

namespace App\Repository;

use App\Model\Task;
use Symfony\Component\Filesystem\Filesystem;

class FileTaskRepository implements TaskRepositoryInterface
{   
    private string $filepath;
    private Filesystem $filesystem;
    
    public function __construct(string $filepath)
    {
        $this->filepath = $filepath;
        $this->filesystem = new Filesystem();
    }
    
    public function findAll(): array
    {
        if (!$this->filesystem->exists($this->filepath)) {
            return [];
        }
        
        $content = file_get_contents($this->filepath);
        if ($content === false || trim($content) === '') {
            return [];
        }
        
        $data = json_decode($content, true);
        if (!is_array($data)) {
            return [];
        }
        
        $tasks = [];
        foreach ($data as $item) {
            if (!is_array($item) || empty($item['title']) || !isset($item['id'])) {
                continue;
            }
            
            $tasks[] = new Task(
                $item['title'] ?? '',
                $item['completed'] ?? false,
                $item['id'] ?? 0
            );
        }
        
        usort($tasks, function($a, $b) {
            return $b->getId() - $a->getId();
        });
        
        return $tasks;
    }
    
    public function add(Task $task): void
    { 
        $tasks = $this->findAll();
        $maxId = 0;
        
        foreach ($tasks as $existingTask) {
            if ($existingTask->getId() > $maxId) {
                $maxId = $existingTask->getId();
            }
        }
        
        $newTask = new Task(
            $task->getTitle(),
            $task->isCompleted(),
            $maxId + 1
        );
        
        array_unshift($tasks, $newTask);
        
        $data = [];
        foreach ($tasks as $taskObj) {
            $data[] = [
                'id' => $taskObj->getId(),
                'title' => $taskObj->getTitle(),
                'completed' => $taskObj->isCompleted()
            ];
        }
        
        $this->filesystem->dumpFile($this->filepath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    
    public function toggle(int $taskId): void
    {
        $tasks = $this->findAll();
        $data = [];
        
        foreach ($tasks as $task) {
            $item = [
                'id' => $task->getId(),
                'title' => $task->getTitle(),
                'completed' => $task->isCompleted()
            ];
            
            if ($task->getId() === $taskId) {
                $item['completed'] = !$task->isCompleted();
            }
            
            $data[] = $item;
        }
        
        $this->filesystem->dumpFile($this->filepath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    
    public function delete(int $taskId): void
    {
        $tasks = $this->findAll();
        $data = [];
        
        foreach ($tasks as $task) {
            if ($task->getId() === $taskId) {
                continue;
            }
            
            $data[] = [
                'id' => $task->getId(),
                'title' => $task->getTitle(),
                'completed' => $task->isCompleted()
            ];
        }
        
        $this->filesystem->dumpFile($this->filepath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}