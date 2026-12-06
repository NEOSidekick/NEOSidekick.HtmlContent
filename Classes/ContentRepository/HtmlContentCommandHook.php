<?php

declare(strict_types=1);

namespace NEOSidekick\HtmlContent\ContentRepository;

use Neos\ContentRepository\Core\CommandHandler\CommandHookInterface;
use Neos\ContentRepository\Core\CommandHandler\CommandInterface;
use Neos\ContentRepository\Core\CommandHandler\Commands;
use Neos\ContentRepository\Core\EventStore\PublishedEvents;
use Neos\ContentRepository\Core\Feature\NodeCreation\Command\CreateNodeAggregateWithNode;
use Neos\ContentRepository\Core\Feature\NodeTypeChange\Command\ChangeNodeAggregateType;
use Neos\ContentRepository\Core\Feature\NodeVariation\Command\CreateNodeVariant;
use Neos\ContentRepository\Core\Feature\Security\Exception\AccessDenied;
use Neos\ContentRepository\Core\Feature\SubtreeTagging\Command\TagSubtree;
use Neos\ContentRepository\Core\Feature\SubtreeTagging\Command\UntagSubtree;
use Neos\ContentRepository\Core\Feature\SubtreeTagging\Dto\SubtreeTag;
use Neos\ContentRepository\Core\Feature\SubtreeTagging\Dto\SubtreeTags;
use Neos\ContentRepository\Core\NodeType\NodeTypeManager;
use Neos\ContentRepository\Core\NodeType\NodeTypeName;
use Neos\ContentRepository\Core\Projection\ContentGraph\ContentGraphReadModelInterface;
use Neos\ContentRepository\Core\Projection\ContentGraph\NodeAggregate;
use Neos\ContentRepository\Core\SharedModel\ContentRepository\ContentRepositoryId;
use Neos\ContentRepository\Core\SharedModel\Node\NodeAggregateId;
use Neos\ContentRepository\Core\SharedModel\Node\NodeVariantSelectionStrategy;
use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Security\Authorization\PrivilegeManagerInterface;
use Neos\Flow\Security\Context as SecurityContext;
use Neos\Neos\Security\Authorization\Privilege\EditNodePrivilege;
use Neos\Neos\Security\Authorization\Privilege\SubtreeTagPrivilegeSubject;

/**
 * Neos 9 checks edit privileges on subtree tags and checks only the parent when a node is created.
 * This hook tags every HTML node, so that the EditNodePrivilege of the policy protects it,
 * and denies creating HTML nodes to users without that privilege.
 *
 * @Flow\Proxy(false)
 */
final readonly class HtmlContentCommandHook implements CommandHookInterface
{
    public const NODE_TYPE = 'NEOSidekick.HtmlContent:Content.Html';
    public const TAG = 'neosidekick.htmlcontent';

    public function __construct(
        private ContentRepositoryId $contentRepositoryId,
        private ContentGraphReadModelInterface $contentGraphReadModel,
        private NodeTypeManager $nodeTypeManager,
        private PrivilegeManagerInterface $privilegeManager,
        private SecurityContext $securityContext,
    ) {
    }

    public function onBeforeHandle(CommandInterface $command): CommandInterface
    {
        if (
            $command instanceof TagSubtree
            && $command->tag->equals(self::tag())
            && $this->findNodeAggregate($command->workspaceName, $command->nodeAggregateId)
                ?->getCoveredDimensionsTaggedBy(self::tag(), withoutInherited: true)
                ->contains($command->coveredDimensionSpacePoint)
        ) {
            // Copying a node repeats its tags, but onAfterHandle has tagged the copy already. Tagging twice
            // throws, so the repeated tag is removed here and set again in onAfterHandle.
            return UntagSubtree::create($command->workspaceName, $command->nodeAggregateId, $command->coveredDimensionSpacePoint, $command->nodeVariantSelectionStrategy, $command->tag);
        }

        if ($this->createsOrChangesHtmlNode($command) && !$this->isGranted()) {
            throw AccessDenied::becauseCommandIsNotGranted($command, sprintf('Only users with the role "NEOSidekick.HtmlContent:Editor" may create "%s" nodes', self::NODE_TYPE));
        }

        return $command;
    }

    public function onAfterHandle(CommandInterface $command, PublishedEvents $events): Commands
    {
        $affectsTag = ($command instanceof TagSubtree || $command instanceof UntagSubtree) && $command->tag->equals(self::tag());
        if (!$affectsTag && !$command instanceof CreateNodeAggregateWithNode && !$command instanceof CreateNodeVariant && !$command instanceof ChangeNodeAggregateType) {
            return Commands::createEmpty();
        }
        $nodeAggregate = $this->findNodeAggregate($command->workspaceName, $command->nodeAggregateId);
        $tagCommand = $nodeAggregate ? self::nextTagCommand($command->workspaceName, $nodeAggregate, $this->nodeTypeManager) : null;

        return $tagCommand ? Commands::create($tagCommand) : Commands::createEmpty();
    }

    /**
     * Returns the command that tags one dimension of the HTML node that is not tagged yet. The hook runs again
     * after that command, so all dimensions get tagged one after the other.
     */
    public static function nextTagCommand(WorkspaceName $workspaceName, NodeAggregate $nodeAggregate, NodeTypeManager $nodeTypeManager): ?TagSubtree
    {
        if (!self::isHtmlNodeType($nodeAggregate->nodeTypeName, $nodeTypeManager)) {
            return null;
        }
        $taggedDimensions = $nodeAggregate->getCoveredDimensionsTaggedBy(self::tag(), withoutInherited: true);
        foreach ($nodeAggregate->coveredDimensionSpacePoints as $dimensionSpacePoint) {
            if (!$taggedDimensions->contains($dimensionSpacePoint)) {
                return TagSubtree::create($workspaceName, $nodeAggregate->nodeAggregateId, $dimensionSpacePoint, NodeVariantSelectionStrategy::STRATEGY_ALL_SPECIALIZATIONS, self::tag());
            }
        }
        return null;
    }

    public static function isHtmlNodeType(NodeTypeName $nodeTypeName, NodeTypeManager $nodeTypeManager): bool
    {
        return $nodeTypeManager->getNodeType($nodeTypeName)?->isOfType(self::NODE_TYPE) ?? false;
    }

    public static function tag(): SubtreeTag
    {
        return SubtreeTag::fromString(self::TAG);
    }

    private function createsOrChangesHtmlNode(CommandInterface $command): bool
    {
        return match (true) {
            $command instanceof CreateNodeAggregateWithNode => self::isHtmlNodeType($command->nodeTypeName, $this->nodeTypeManager),
            $command instanceof ChangeNodeAggregateType => self::isHtmlNodeType($command->newNodeTypeName, $this->nodeTypeManager)
                || $this->isHtmlNodeAggregate($command->workspaceName, $command->nodeAggregateId),
            $command instanceof CreateNodeVariant => $this->isHtmlNodeAggregate($command->workspaceName, $command->nodeAggregateId),
            default => false,
        };
    }

    private function isGranted(): bool
    {
        if ($this->securityContext->areAuthorizationChecksDisabled()) {
            return true;
        }
        return $this->privilegeManager->isGranted(EditNodePrivilege::class, new SubtreeTagPrivilegeSubject(SubtreeTags::create(self::tag()), $this->contentRepositoryId));
    }

    private function isHtmlNodeAggregate(WorkspaceName $workspaceName, NodeAggregateId $nodeAggregateId): bool
    {
        $nodeAggregate = $this->findNodeAggregate($workspaceName, $nodeAggregateId);
        return $nodeAggregate !== null && self::isHtmlNodeType($nodeAggregate->nodeTypeName, $this->nodeTypeManager);
    }

    private function findNodeAggregate(WorkspaceName $workspaceName, NodeAggregateId $nodeAggregateId): ?NodeAggregate
    {
        return $this->contentGraphReadModel->getContentGraph($workspaceName)->findNodeAggregateById($nodeAggregateId);
    }
}
