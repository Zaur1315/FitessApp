<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\UserProfile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class ProfileController extends AbstractController
{
    public function show(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Unauthenticated.'], 401);
        }

        $profile = $user->getProfile();

        if (!$profile instanceof UserProfile) {
            return $this->json(['profile' => null]);
        }

        return $this->json([
            'profile' => $this->serializeProfile($profile),
        ]);
    }

    public function save(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Unauthenticated.'], 401);
        }

        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $age = (int) ($payload['age'] ?? 0);
        $height = (int) ($payload['height'] ?? 0);
        $weight = (float) ($payload['weight'] ?? 0);
        $gender = trim((string) ($payload['gender'] ?? ''));
        $activityLevel = trim((string) ($payload['activity_level'] ?? ''));
        $goal = trim((string) ($payload['goal'] ?? ''));

        $allowedGenders = ['male', 'female'];
        $allowedActivityLevels = ['sedentary', 'light', 'moderate', 'active', 'very_active'];
        $allowedGoals = ['lose_weight', 'maintain_weight', 'gain_muscle'];

        if ($age < 10 || $age > 100) {
            return $this->json(['message' => 'Invalid age.'], 422);
        }

        if ($height < 100 || $height > 250) {
            return $this->json(['message' => 'Invalid height.'], 422);
        }

        if ($weight < 30 || $weight > 300) {
            return $this->json(['message' => 'Invalid weight.'], 422);
        }

        if (!in_array($gender, $allowedGenders, true)) {
            return $this->json(['message' => 'Invalid gender.'], 422);
        }

        if (!in_array($activityLevel, $allowedActivityLevels, true)) {
            return $this->json(['message' => 'Invalid activity level.'], 422);
        }

        if (!in_array($goal, $allowedGoals, true)) {
            return $this->json(['message' => 'Invalid goal.'], 422);
        }

        $profile = $user->getProfile();

        if (!$profile instanceof UserProfile) {
            $profile = new UserProfile();
            $profile->setUser($user);
            $profile->setCreatedAt(new \DateTimeImmutable());
        }

        $profile
            ->setAge($age)
            ->setHeight($height)
            ->setWeight($weight)
            ->setGender($gender)
            ->setActivityLevel($activityLevel)
            ->setGoal($goal)
            ->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->persist($profile);
        $entityManager->flush();

        return $this->json([
            'message' => 'Profile saved successfully.',
            'profile' => $this->serializeProfile($profile),
        ]);
    }

    private function serializeProfile(UserProfile $profile): array
    {
        return [
            'id' => $profile->getId(),
            'age' => $profile->getAge(),
            'height' => $profile->getHeight(),
            'weight' => $profile->getWeight(),
            'gender' => $profile->getGender(),
            'activity_level' => $profile->getActivityLevel(),
            'goal' => $profile->getGoal(),
        ];
    }
}
