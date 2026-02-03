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

#[Route('/api/users', name: 'api_users_')]
class UserController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private MongoDBService $mongoService
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $users = $this->userRepository->findPaginated($page, $limit);
        $total = $this->userRepository->countAll();

        return $this->json([
            'success' => true,
            'data' => array_map(fn(User $user) => $user->toArray(), $users),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'Utilisateur non trouvé',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->mongoService->logAction('user_viewed', [
            'user_id' => $id,
            'viewed_by' => $this->getUser()?->getId(),
        ]);

        return $this->json([
            'success' => true,
            'data' => $user->toArray(),
        ]);
    }

    #[Route('', name: 'store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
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
             ->setRoles($data['roles'] ?? []);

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

        $this->mongoService->logAction('user_created', [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'created_by' => $this->getUser()?->getId(),
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Utilisateur créé avec succès',
            'data' => $user->toArray(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'Utilisateur non trouvé',
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json([
                'success' => false,
                'error' => 'Données JSON invalides',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['email'])) {
            $user->setEmail($data['email']);
        }
        if (isset($data['first_name'])) {
            $user->setFirstName($data['first_name']);
        }
        if (isset($data['last_name'])) {
            $user->setLastName($data['last_name']);
        }
        if (isset($data['roles'])) {
            $user->setRoles($data['roles']);
        }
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

        $this->entityManager->flush();

        $this->mongoService->logAction('user_updated', [
            'user_id' => $id,
            'updated_by' => $this->getUser()?->getId(),
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Utilisateur mis à jour',
            'data' => $user->toArray(),
        ]);
    }

    #[Route('/{id}', name: 'destroy', methods: ['DELETE'])]
    public function destroy(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'Utilisateur non trouvé',
            ], Response::HTTP_NOT_FOUND);
        }

        $email = $user->getEmail();
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $this->mongoService->logAction('user_deleted', [
            'user_id' => $id,
            'email' => $email,
            'deleted_by' => $this->getUser()?->getId(),
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Utilisateur supprimé',
        ]);
    }
}
