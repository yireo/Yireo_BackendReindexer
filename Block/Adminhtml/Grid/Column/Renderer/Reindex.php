<?php
declare(strict_types=1);

namespace Yireo\BackendReindexer\Block\Adminhtml\Grid\Column\Renderer;

use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Math\Random;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

class Reindex extends AbstractRenderer
{
    public function __construct(
        Context $context,
        private readonly FormKey $formKey,
        private readonly SecureHtmlRenderer $secureHtmlRenderer,
        private readonly Random $random,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function render(DataObject $row): string
    {
        $indexerId = (string)$row->getData('indexer_id');
        if ($indexerId === '') {
            return '&nbsp;';
        }

        $linkId = 'reindex-' . $this->random->getRandomString(10);
        $script = sprintf(
            "var f=document.createElement('form');f.method='post';f.action=%s;"
            . "[['form_key',%s],['indexer_ids[]',%s]].forEach(function(p){"
            . "var i=document.createElement('input');i.type='hidden';i.name=p[0];i.value=p[1];f.appendChild(i);});"
            . "document.body.appendChild(f);f.submit();return false;",
            json_encode($this->getUrl('reindexer/indexer/massReindex'), JSON_HEX_TAG | JSON_HEX_AMP),
            json_encode($this->formKey->getFormKey(), JSON_HEX_TAG | JSON_HEX_AMP),
            json_encode($indexerId, JSON_HEX_TAG | JSON_HEX_AMP)
        );

        return '<a href="#" id="' . $this->escapeHtmlAttr($linkId) . '">'
            . $this->escapeHtml((string)__('Reindex'))
            . '</a>'
            . $this->secureHtmlRenderer->renderEventListenerAsTag('onclick', $script, '#' . $linkId);
    }
}
