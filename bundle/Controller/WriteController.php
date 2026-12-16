<?php
namespace Tunacan\Bundle\Controller;

use DI\Attribute\Inject;

use Tunacan\Bundle\Component\Console;
use Tunacan\Bundle\Component\Content;
use Tunacan\Bundle\DataObject\CardDTO;
use Tunacan\Bundle\DataObject\PostDTO;
use Tunacan\Bundle\Service\CardServiceInterface;
use Tunacan\Bundle\Service\FileUploadServiceInterface;
use Tunacan\Bundle\Service\ManagementServiceInterface;
use Tunacan\Bundle\Service\PostServiceInterface;
use Tunacan\Bundle\Service\WriteCardServiceInterface;
use Tunacan\Bundle\Service\WritePostServiceInterface;
use Tunacan\Database\DataSource;
use Tunacan\MVC\BaseController;

class WriteController extends BaseController
{
    #[Inject]
    private CardServiceInterface $cardService;
    #[Inject]
    private FileUploadServiceInterface $fileUploadService;
    #[Inject]
    private WritePostServiceInterface $writePostService;
    #[Inject]
    private WriteCardServiceInterface $writeCardService;
    #[Inject]
    private PostServiceInterface $postService;
    #[Inject]
    private ManagementServiceInterface $mgmtService;

    public function run(): string
    {
        if ($this->request->getPostParam('type') === 'card') {
            return $this->writeCard();
        } elseif ($this->request->getPostParam('type') === 'post') {
            return $this->writePost();
        } else {
            $this->response->addHeader('HTTP/1.1 500 Internal Server Error');
            $this->response->addAttribute('error_title', 'Bad request.');
            return 'error';
        }
    }

    public function writeCard()
    {
        try {
            $bbsUID = $this->validBbsUID($this->request->getPostParam('bbs_uid'));
            $this->writePostService->checkAbuseRequest($this->request->getPostParam('content'));
            DataSource::beginTransaction();
            $cardDTO = new CardDTO();
            $cardDTO->setBbsUID($bbsUID);
            $cardDTO->setTitle($this->request->getPostParam('title'));
            $cardDTO->setPassword($this->request->getPostParam('password'));
            $cardUID = $this->writeCardService->writeCard($cardDTO);
            $createdCardDTO = $this->cardService->getCardDataOnlyByCardUID($cardUID);

            $postDTO = new PostDTO();
            $postDTO->setOrder(0);
            $postDTO->setCardUID($cardUID);
            $postDTO->setCreateDate($createdCardDTO->getOpenDate());
            $postDTO->setBbsUID($bbsUID);
            $postDTO->setName($this->request->getPostParam('name'));
            $postDTO->setContent(new Content(htmlspecialchars($this->request->getPostParam('content'))));
            $postDTO->setImage(null);
            $postDTO->setIp($this->request->getServerInfo('REMOTE_ADDR'));
            if ($this->hasUpload()) {
                $imageName = $this->fileUploadService->putImage(
                    $this->request->getFile('image'),
                    $cardUID,
                    0
                );
                $postDTO->setImage($imageName);
            }
            $this->writePostService->writePost($postDTO, new Console($this->request->getPostParam('console')));
            DataSource::commit();
            DataSource::clear();
            $this->response->addHeader('Refresh:2; url=' . $this->backUrl("/index/{$bbsUID}"));
            return 'write';
        } catch (\Throwable $e) {
            DataSource::rollBack();
            DataSource::clear();
            $this->response->addHeader('HTTP/1.1 500 Internal Server Error');
            $this->response->addAttribute('error_title', htmlspecialchars($e->getMessage(), ENT_QUOTES));
            return 'error';
        }
    }

    public function writePost()
    {
        try {
            $console = new Console($this->request->getPostParam('console'));
            if ($console->hasManageConsole()) {
                $this->mgmtService->apply(
                    $this->request->getPostParam('card_uid'),
                    $this->request->getPostParam('content')
                );
            } else {
                $this->writePostService->checkAbuseRequest($this->request->getPostParam('content'));
                $postDTO = new PostDTO();
                $postDTO->setOrder(
                    $this->postService->getLastPostOrder($this->request->getPostParam('card_uid')) + 1
                );
                $postDTO->setCardUID($this->request->getPostParam('card_uid'));
                $postDTO->setBbsUID($this->validBbsUID($this->request->getPostParam('bbs_uid')));
                $postDTO->setName($this->request->getPostParam('name'));
                $postDTO->setContent(new Content(htmlspecialchars($this->request->getPostParam('content'))));
                $postDTO->setImage(null);
                $postDTO->setIp($this->request->getServerInfo('REMOTE_ADDR'));
                $image = $this->request->getFile('image');
                if (is_array($image) && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if (in_array($image['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                        throw new \Exception('File larger than PHP configuration.');
                    }
                    if ($this->hasUpload()) {
                        $imageName = $this->fileUploadService->putImage(
                            $this->request->getFile('image'),
                            $this->request->getPostParam('card_uid'),
                            $this->cardService->getCardSize($this->request->getPostParam('card_uid'))
                        );
                        $postDTO->setImage($imageName);
                    }
                }
                $this->writePostService->writePost($postDTO, $console);
            }
            $back = $this->backUrl('/');
            $redirect_url = (!$console->hasRelayConsole()) ? $back : strtok($back, '#') . '#input_box';
            $this->response->addHeader("Refresh:2; url={$redirect_url}");
            return 'write';
        } catch (\Throwable $e) {
            $this->response->addHeader('HTTP/1.1 500 Internal Server Error');
            $this->response->addAttribute('error_title', htmlspecialchars($e->getMessage(), ENT_QUOTES));
            return 'error';
        }
    }

    /**
     * @throws \Exception
     */
    private function validBbsUID($bbsUID): string
    {
        if (!is_string($bbsUID) || !preg_match('/^[A-Za-z0-9_]{1,10}$/', $bbsUID)) {
            throw new \Exception('Invalid board.');
        }
        return $bbsUID;
    }

    private function hasUpload(): bool
    {
        $image = $this->request->getFile('image');
        return is_array($image)
            && ($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && ($image['size'] ?? 0) > 0;
    }

    /** Same-site referer only, so the Refresh header cannot bounce users elsewhere. */
    private function backUrl(string $fallback): string
    {
        $referer = (string)$this->request->getServerInfo('HTTP_REFERER');
        $host = (string)$this->request->getServerInfo('HTTP_HOST');
        $parts = parse_url($referer);
        if ($referer !== '' && $parts !== false && ($parts['host'] ?? null) === $host) {
            return $referer;
        }
        return $fallback;
    }
}
