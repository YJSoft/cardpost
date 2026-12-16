<?php
namespace Tunacan\Util;

use DI\Attribute\Inject;
use Tunacan\Http\Response;

class PageResolver
{
    private LoaderInterface $loader;
    private ContextParser $parser;
    private string $siteName;

    public function __construct(
        #[Inject('view.page.loader')] LoaderInterface $loader,
        ContextParser $parser,
        #[Inject('site.name')] string $siteName
    ) {
        $this->loader = $loader;
        $this->parser = $parser;
        $this->siteName = $siteName;
    }

    public function resolve(string $page, Response $response)
    {
        return $this->parser->parse(
            $this->loader->load($page),
            ['site_name' => htmlspecialchars($this->siteName, ENT_QUOTES)] + $response->getAttributeList()
        );
    }
}
