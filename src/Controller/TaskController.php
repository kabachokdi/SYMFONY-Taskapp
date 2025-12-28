<?php

namespace App\Controller;

use App\Model\Task;
use App\Repository\FileTaskRepository;
use App\Repository\MySqlTaskRepository;
use App\Repository\InMemoryTaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class TaskController extends AbstractController
{
    #[Route('/', name: 'task_list')]
    public function list(
        Request $request,
        MySqlTaskRepository $mysqlRepository,
        FileTaskRepository $fileRepository,
        InMemoryTaskRepository $memoryRepository
    ): Response {
        $session = $request->getSession();
        $mode = $session->get('repository_mode', 'mysql');
        $repository = $this->getRepositoryByMode($mode, $mysqlRepository, $fileRepository, $memoryRepository);
        
        $tasks = $repository->findAll();
        
        return $this->render('task/list.html.twig', [
            'tasks' => $tasks,
            'mode' => $mode,
        ]);
    }

    #[Route('/add', name: 'task_add', methods: ['GET', 'POST'])]
    public function add(
        Request $request,
        MySqlTaskRepository $mysqlRepository,
        FileTaskRepository $fileRepository,
        InMemoryTaskRepository $memoryRepository
    ): Response {
        $session = $request->getSession();
        $mode = $session->get('repository_mode', 'mysql');
        $repository = $this->getRepositoryByMode($mode, $mysqlRepository, $fileRepository, $memoryRepository);
        
        if ($request->isMethod('POST')) {
            $title = trim($request->request->get('title', ''));
            if (!empty($title)) {
                $task = new Task($title);
                $repository->add($task);
                return $this->redirectToRoute('task_list');
            }
        }
        
        return $this->render('task/add.html.twig', [
            'mode' => $mode,
        ]);
    }

    #[Route('/toggle/{id}', name: 'task_toggle')]
    public function toggle(
        int $id,
        Request $request,
        MySqlTaskRepository $mysqlRepository,
        FileTaskRepository $fileRepository,
        InMemoryTaskRepository $memoryRepository
    ): Response {
        $session = $request->getSession();
        $mode = $session->get('repository_mode', 'mysql');
        $repository = $this->getRepositoryByMode($mode, $mysqlRepository, $fileRepository, $memoryRepository);
        
        $repository->toggle($id);
        return $this->redirectToRoute('task_list');
    }

    #[Route('/delete/{id}', name: 'task_delete')]
    public function delete(
        int $id,
        Request $request,
        MySqlTaskRepository $mysqlRepository,
        FileTaskRepository $fileRepository,
        InMemoryTaskRepository $memoryRepository
    ): Response {
        $session = $request->getSession();
        $mode = $session->get('repository_mode', 'mysql');
        $repository = $this->getRepositoryByMode($mode, $mysqlRepository, $fileRepository, $memoryRepository);
        
        $repository->delete($id);
        return $this->redirectToRoute('task_list');
    }

    #[Route('/switch-mode/{mode}', name: 'task_switch_mode')]
    public function switchMode(string $mode, Request $request): Response
    {
        $session = $request->getSession();
        if (in_array($mode, ['mysql', 'file', 'memory'])) {
            $session->set('repository_mode', $mode);
        }
        
        return $this->redirectToRoute('task_list');
    }

    private function getRepositoryByMode(
        string $mode,
        MySqlTaskRepository $mysqlRepository,
        FileTaskRepository $fileRepository,
        InMemoryTaskRepository $memoryRepository
    ) {
        return match ($mode) {
            'file' => $fileRepository,
            'memory' => $memoryRepository,
            default => $mysqlRepository,
        };
    }
}