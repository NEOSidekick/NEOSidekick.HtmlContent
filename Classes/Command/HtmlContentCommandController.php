<?php

declare(strict_types=1);

namespace NEOSidekick\HtmlContent\Command;

use Neos\ContentRepository\Core\NodeType\NodeTypeName;
use Neos\ContentRepository\Core\SharedModel\ContentRepository\ContentRepositoryId;
use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\ContentRepositoryRegistry\ContentRepositoryRegistry;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Cli\CommandController;
use Neos\Flow\Security\Context as SecurityContext;
use NEOSidekick\HtmlContent\ContentRepository\HtmlContentCommandHook;

class HtmlContentCommandController extends CommandController
{
    #[Flow\Inject]
    protected ContentRepositoryRegistry $contentRepositoryRegistry;

    #[Flow\Inject]
    protected SecurityContext $securityContext;

    /**
     * Tag HTML content nodes so that only permitted users can edit them
     *
     * New HTML content nodes are tagged automatically. Run this command once for nodes that existed before,
     * for example after the content was migrated from Neos 8. Other workspaces get the tags when they are
     * synchronized with the given workspace.
     *
     * @param string $workspace The workspace whose nodes are tagged
     * @param string $contentRepository The content repository
     */
    public function tagNodesCommand(string $workspace = 'live', string $contentRepository = 'default'): void
    {
        $contentRepositoryInstance = $this->contentRepositoryRegistry->get(ContentRepositoryId::fromString($contentRepository));
        $workspaceName = WorkspaceName::fromString($workspace);
        $nodeTypeManager = $contentRepositoryInstance->getNodeTypeManager();
        $nodeTypeNames = [HtmlContentCommandHook::NODE_TYPE, ...array_keys($nodeTypeManager->getSubNodeTypes(HtmlContentCommandHook::NODE_TYPE))];

        $taggedNodes = 0;
        foreach ($nodeTypeNames as $nodeTypeName) {
            foreach ($contentRepositoryInstance->getContentGraph($workspaceName)->findNodeAggregatesByType(NodeTypeName::fromString($nodeTypeName)) as $nodeAggregate) {
                $tagCommand = HtmlContentCommandHook::nextTagCommand($workspaceName, $nodeAggregate, $nodeTypeManager);
                if ($tagCommand === null) {
                    continue;
                }
                // The command hook tags the remaining dimensions of the node after this command.
                $this->securityContext->withoutAuthorizationChecks(fn () => $contentRepositoryInstance->handle($tagCommand));
                $taggedNodes++;
            }
        }
        $this->outputLine('Tagged %d HTML content node(s) in workspace "%s".', [$taggedNodes, $workspace]);
    }
}
