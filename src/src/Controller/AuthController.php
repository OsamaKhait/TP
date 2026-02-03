<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\MongoDBService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api', name: 'api_auth_')]
class AuthController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private MongoDBService $mongoService
    ) {}

    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json([
                'success' => false,
                'error' => 'Données JSON invalides',
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($this->userRepository->findByEmail($data['email'] ?? '')) {
            return $this->json([
                'success' => false,
                'error' => 'Cet email est déjà utilisé',
            ], Response::HTTP_CONFLICT);
        }

        $user = new User();
        $user->setEmail($data['email'] ?? '')
             ->setFirstName($data['first_name'] ?? '')
             ->setLastName($data['last_name'] ?? '')
             ->setRoles(['ROLE_USER']);

        if (!empty($data['password'])) {
            $hashedPassword = $this->passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return $this->json([
                'success' => false,
                'errors' => $errorMessages,
            ], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->mongoService->logAction('user_registered', [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Inscription réussie',
            'data' => $user->toArray(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'timestamp' => (new \DateTime())->format('Y-m-d H:i:s'),
            'service' => 'SkillHub API',
            'version' => '1.0.0',
        ]);
    }

    #[Route('/profile', name: 'profile', methods: ['GET'])]
    public function profile(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'Non authentifié',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $logs = $this->mongoService->getUserLogs($user->getId(), 10);

        return $this->json([
            'success' => true,
            'data' => [
                'user' => $user->toArray(),
                'recent_activity' => array_map(function ($log) {
                    return [
                        'action' => $log['action'],
                        'timestamp' => $log['timestamp']->toDateTime()->format('Y-m-d H:i:s'),
                    ];
                }, $logs),
            ],
        ]);
    }
}
