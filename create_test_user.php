<?php
require __DIR__ . '/vendor/autoload.php';

use App\Kernel;
use App\Entity\User;
use App\Entity\Membership;
use App\Enum\OfficeFunction;

$kernel = new Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

$em = $container->get('doctrine.orm.entity_manager');
$hasher = $container->get('security.user_password_hasher.default');

// Test 1: Utilisateur avec OfficeFunction::None et ROLE_USER
$user1 = new User();
$user1->setEmail('test-none@example.com');
$user1->setFirstName('Test');
$user1->setLastName('None');
$user1->setPassword($hasher->hashPassword($user1, 'password1234'));
$user1->setRoles(['ROLE_USER']);
$user1->setOfficeFunction(OfficeFunction::None);
$user1->setIsRegistrationConfirmed(true);
$em->persist($user1);

// Test 2: Utilisateur avec OfficeFunction::ActiveMember mais sans Membership
$user2 = new User();
$user2->setEmail('test-active-no-membership@example.com');
$user2->setFirstName('Test');
$user2->setLastName('ActiveNoMembership');
$user2->setPassword($hasher->hashPassword($user2, 'password1234'));
$user2->setRoles(['ROLE_MEMBER']);
$user2->setOfficeFunction(OfficeFunction::ActiveMember);
$user2->setIsRegistrationConfirmed(true);
$em->persist($user2);

// Test 3: Utilisateur avec OfficeFunction::ActiveMember AVEC Membership
$user3 = new User();
$user3->setEmail('test-active-with-membership@example.com');
$user3->setFirstName('Test');
$user3->setLastName('ActiveWithMembership');
$user3->setPassword($hasher->hashPassword($user3, 'password1234'));
$user3->setRoles(['ROLE_MEMBER']);
$user3->setOfficeFunction(OfficeFunction::ActiveMember);
$user3->setIsRegistrationConfirmed(true);

$membership = new Membership();
$membership->setUser($user3);
$membership->setIsActive(true);
$membership->setAmount(2000); // 20 euros
$membership->setPaymentStatus('paid');
$membership->setStartedAt(new \DateTimeImmutable());
$membership->setExpiresAt((new \DateTimeImmutable())->add(new \DateInterval('P1Y')));
$em->persist($membership);
$em->persist($user3);

$em->flush();

echo "Test 1 - User with None:\n";
echo "  ID: " . $user1->getId() . "\n";
echo "  OfficeFunction: " . $user1->getOfficeFunction()->value . "\n";
echo "  Roles: " . implode(', ', $user1->getRoles()) . "\n";
echo "  hasActiveMembership: " . ($user1->hasActiveMembership() ? 'true' : 'false') . "\n\n";

echo "Test 2 - User with ActiveMember but no Membership:\n";
echo "  ID: " . $user2->getId() . "\n";
echo "  OfficeFunction: " . $user2->getOfficeFunction()->value . "\n";
echo "  Roles: " . implode(', ', $user2->getRoles()) . "\n";
echo "  hasActiveMembership: " . ($user2->hasActiveMembership() ? 'true' : 'false') . "\n\n";

echo "Test 3 - User with ActiveMember and Membership:\n";
echo "  ID: " . $user3->getId() . "\n";
echo "  OfficeFunction: " . $user3->getOfficeFunction()->value . "\n";
echo "  Roles: " . implode(', ', $user3->getRoles()) . "\n";
echo "  hasActiveMembership: " . ($user3->hasActiveMembership() ? 'true' : 'false') . "\n";
