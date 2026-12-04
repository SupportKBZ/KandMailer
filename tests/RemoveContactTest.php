<?php

use KandMailer\MailerClient;

beforeEach(function () {
    $this->mailer = createMailer();
});

describe('Remove Contact', function () {
    it('Remove contact missing scenario - API error', function () {
        $this->mailer
            ->toEmail('john@example.com')
            ->toPhone('+33628361721');

        $mockHttp = getMockHttp($this->mailer);
        $mockHttp->setResponse(['message' => 'The scenario field is required.'], 422);

        expect(fn() => $this->mailer->remove())->toThrow(RuntimeException::class);
    });
    
    it('Remove contact with invalid email - client validation', function () {
        expect(fn() => $this->mailer
            ->scenario('newsletter')
            ->toEmail('invalid-email')
        )->toThrow(InvalidArgumentException::class, 'Email invalide: invalid-email');
    });

    it('Add contact with invalid phone - client validation', function () {
        expect(fn() => $this->mailer
            ->scenario('newsletter')
            ->toPhone('123')
        )->toThrow(InvalidArgumentException::class, 'Numéro de téléphone invalide: 123');
    });

    it('Remove contact with phone - API success', function () {
        $this->mailer
            ->scenario('newsletter')
            ->toPhone('+33628361721');

        $mockHttp = getMockHttp($this->mailer);
        $mockHttp->setResponse(['status' => 'success'], 200);

        $result = $this->mailer->remove();
        expect($result)->toBeString();
        $result = json_decode($result, true);
        expect($result['status'])->toBe('success');

        $url = $mockHttp->getLastUrl();
        $payload = $mockHttp->getLastPayload();

        expect($url)->toContain('/contact/remove');
        expect($payload['scenario'])->toBe('newsletter');
        expect($payload['phone'])->toBe('+33628361721');
    });

    it('Remove contact with email - API success', function () {
        $this->mailer
            ->scenario('newsletter')
            ->toEmail('john@example.com');

        $mockHttp = getMockHttp($this->mailer);
        $mockHttp->setResponse(['status' => 'success'], 200);

        $result = $this->mailer->remove();
        expect($result)->toBeString();
        $result = json_decode($result, true);
        expect($result['status'])->toBe('success');

        $url = $mockHttp->getLastUrl();
        $payload = $mockHttp->getLastPayload();

        expect($url)->toContain('/contact/remove');
        expect($payload['scenario'])->toBe('newsletter');
        expect($payload['email'])->toBe('john@example.com');
    });

    it('Remove contact with multiple emails - should throw exception', function () {
        expect(fn() => $this->mailer
            ->scenario('newsletter')
            ->toEmail(['john@example.com', 'jane@example.com'])
            ->remove()
        )->toThrow(
            InvalidArgumentException::class, 
            'remove() ne peut être utilisé qu\'avec un seul destinataire. Utilisez email($email) ou phone($phone) avec une chaîne, pas un tableau.'
        );
    });

    it('Remove contact with multiple phones - should throw exception', function () {
        expect(fn() => $this->mailer
            ->scenario('newsletter')
            ->toPhone(['+33628361721', '+33612345678'])
            ->remove()
        )->toThrow(
            InvalidArgumentException::class, 
            'remove() ne peut être utilisé qu\'avec un seul destinataire. Utilisez email($email) ou phone($phone) avec une chaîne, pas un tableau.'
        );
    });
});

describe('Remove Contact by accountId', function () {
    it('Remove all contacts of an accountId without email or phone', function () {
        $mockHttp = getMockHttp($this->mailer);
        $mockHttp->setResponse(['status' => 'success'], 200);

        $this->mailer
            ->scenario('relaunch_partners_sign')
            ->accountId('SAGE-001')
            ->remove();

        expect($mockHttp->getLastUrl())->toBe('https://api.exemple.com/contact/remove');
        expect($mockHttp->getLastPayload())->toBe([
            'scenario' => 'relaunch_partners_sign',
            'account_id' => 'SAGE-001',
        ]);
    });

    it('Remove a contact with accountId and email', function () {
        $mockHttp = getMockHttp($this->mailer);
        $mockHttp->setResponse(['status' => 'success'], 200);

        $this->mailer
            ->scenario('relaunch_partners_sign')
            ->accountId('SAGE-001')
            ->toEmail('partner@example.com')
            ->remove();

        expect($mockHttp->getLastUrl())->toContain('/contact/remove');
        expect($mockHttp->getLastPayload())->toBe([
            'email' => 'partner@example.com',
            'scenario' => 'relaunch_partners_sign',
            'account_id' => 'SAGE-001',
        ]);
    });

    it('Remove without email, phone or accountId - should throw exception', function () {
        $mockHttp = getMockHttp($this->mailer);

        expect(fn() => $this->mailer->scenario('relaunch_partners_sign')->remove())->toThrow(
            InvalidArgumentException::class,
            'remove() nécessite un email, un téléphone et/ou un accountId non vide.',
        );
        expect($mockHttp->getLastRequest())->toBeEmpty();
    });

    it('Remove with a blank accountId - should throw exception', function (string $accountId) {
        $mockHttp = getMockHttp($this->mailer);

        expect(fn() => $this->mailer
            ->scenario('relaunch_partners_sign')
            ->accountId($accountId)
            ->remove()
        )->toThrow(
            InvalidArgumentException::class,
            'remove() nécessite un email, un téléphone et/ou un accountId non vide.',
        );
        expect($mockHttp->getLastRequest())->toBeEmpty();
    })->with(['', '   ', '0']);

    it('Remove with accountId only and no scenario - should throw exception', function (
        ?string $scenario,
    ) {
        $mockHttp = getMockHttp($this->mailer);

        if ($scenario !== null) {
            $this->mailer->scenario($scenario);
        }

        expect(fn() => $this->mailer->accountId('SAGE-001')->remove())->toThrow(
            InvalidArgumentException::class,
            'remove() avec un accountId seul nécessite un scenario() non vide.',
        );
        expect($mockHttp->getLastRequest())->toBeEmpty();
    })->with([null, '', '   ', '0']);

    it('Remove with accountId and multiple emails - should throw exception', function () {
        $mockHttp = getMockHttp($this->mailer);

        expect(fn() => $this->mailer
            ->scenario('relaunch_partners_sign')
            ->accountId('SAGE-001')
            ->toEmail(['john@example.com', 'jane@example.com'])
            ->remove()
        )->toThrow(
            InvalidArgumentException::class,
            'remove() ne peut être utilisé qu\'avec un seul destinataire.',
        );
        expect($mockHttp->getLastRequest())->toBeEmpty();
    });

    it('Add with accountId only - should still throw exception', function () {
        $mockHttp = getMockHttp($this->mailer);

        expect(fn() => $this->mailer
            ->scenario('relaunch_partners_sign')
            ->accountId('SAGE-001')
            ->add()
        )->toThrow(InvalidArgumentException::class, 'add() nécessite un email et/ou un téléphone.');
        expect($mockHttp->getLastRequest())->toBeEmpty();
    });
});
