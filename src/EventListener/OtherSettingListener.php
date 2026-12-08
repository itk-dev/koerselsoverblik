<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Repository\OtherSettingException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

/**
 * Shows a page that tells the admin to run the command, when the totals were built with another
 * value of a setting. The default error page tells nothing, so somebody must first read the log.
 */
#[AsEventListener(
    event: KernelEvents::EXCEPTION,
    method: 'onKernelException',
    // After the error listener logs the exception, and before it renders the error page. See
    // OidcLoginFailureListener.
    priority: -64,
)]
final readonly class OtherSettingListener
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$event->isMainRequest() || !$exception instanceof OtherSettingException) {
            return;
        }

        $content = $this->twig->render('error/other_setting.html.twig', [
            'notice' => OtherSettingException::NOTICE === $exception->setting,
            'fixed_driver' => OtherSettingException::FIXED_DRIVER === $exception->setting,
            'read_copies' => $exception->needsReadOfCopies(),
            'minutes' => $exception->minutes,
            'command' => $exception->command,
        ]);

        // The pages come back when the admin has run the command.
        $response = new Response($content, Response::HTTP_SERVICE_UNAVAILABLE);
        $response->headers->set('Cache-Control', 'no-store, private');

        $event->setResponse($response);
    }
}
