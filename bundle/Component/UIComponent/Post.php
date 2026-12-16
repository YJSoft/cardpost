<?php
namespace Tunacan\Bundle\Component\UIComponent;

use Tunacan\Bundle\DataObject\PostDTO;
use Tunacan\MVC\AbstractComponent;

class Post extends AbstractComponent
{
    protected static $templateName = 'post';
    /** @var PostDTO */
    private $postDTO;
    /** @var \DateTimeZone */
    private $timezone;
    /** @var string */
    private $dateFormat;
    /** @var string */
    private $imageDomain;

    public function setDateFormat(string $dateFormat)
    {
        $this->dateFormat = $dateFormat;
    }

    public function setImageDomain(string $imageDomain)
    {
        $this->imageDomain = $imageDomain;
    }

    public function setPostDTO(PostDTO $postDTO)
    {
        $this->postDTO = $postDTO;
    }

    /**
     * @param \DateTimeZone $timezone
     */
    public function setTimezone(\DateTimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }

    public function __toString()
    {
        if ($this->postDTO->getStatus() == 1) {
            return $this->parser->parse($this->template, [
                'postUID' => $this->postDTO->getPostUID(),
                'order' => $this->postDTO->getOrder(),
                'name' => $this->postDTO->getName(),
                'userID' => $this->postDTO->getUserID(),
                'time' => $this->postDTO->getCreateDate()
                    ->setTimezone($this->timezone)
                    ->format($this->dateFormat),
                'content' => $this->postDTO->getContent()
                    ->applyAnchor($this->postDTO->getBbsUID(), $this->postDTO->getCardUID())
                    ->__toString(),
                'image' => $this->getImageWithTag()
            ]);
        } else {
            return '';
        }
    }

    private function getImageWithTag()
    {
        $image = (string)$this->postDTO->getImage();
        if ($image === '') {
            return '';
        }
        // Only files stored by DiscStorage are rendered (no remote probing).
        if (preg_match('#^image/\d+/[A-Za-z0-9._-]+$#', $image)
            && is_file(\Tunacan\Bundle\Component\DiscStorage::root() . '/' . $image)
        ) {
            $src = rtrim($this->imageDomain, '/') . '/'
                . implode('/', array_map('rawurlencode', explode('/', $image)));
            $src = htmlspecialchars($src, ENT_QUOTES);
            return "<a href='{$src}'><img class='thumbnail' src='{$src}' loading='lazy' alt=''/></a>";
        }
        return "<span class='thumbnail missing'>[이미지 없음]</span>";
    }
}
