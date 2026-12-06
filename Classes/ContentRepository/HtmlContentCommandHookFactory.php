<?php

declare(strict_types=1);

namespace NEOSidekick\HtmlContent\ContentRepository;

use Neos\ContentRepository\Core\CommandHandler\CommandHookInterface;
use Neos\ContentRepository\Core\Factory\CommandHookFactoryInterface;
use Neos\ContentRepository\Core\Factory\CommandHooksFactoryDependencies;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Security\Authorization\PrivilegeManagerInterface;
use Neos\Flow\Security\Context as SecurityContext;

#[Flow\Scope('singleton')]
final class HtmlContentCommandHookFactory implements CommandHookFactoryInterface
{
    #[Flow\Inject]
    protected PrivilegeManagerInterface $privilegeManager;

    #[Flow\Inject]
    protected SecurityContext $securityContext;

    public function build(CommandHooksFactoryDependencies $commandHooksFactoryDependencies): CommandHookInterface
    {
        return new HtmlContentCommandHook(
            $commandHooksFactoryDependencies->contentRepositoryId,
            $commandHooksFactoryDependencies->contentGraphReadModel,
            $commandHooksFactoryDependencies->nodeTypeManager,
            $this->privilegeManager,
            $this->securityContext,
        );
    }
}
