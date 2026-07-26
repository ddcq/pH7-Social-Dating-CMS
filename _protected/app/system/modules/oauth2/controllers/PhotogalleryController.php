<?php
/**
 * OAuth2 Photo Gallery API Controller
 *
 * Session-based photo album browsing with search, sorting and pagination.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use PDO;
use PH7\Framework\Image\FileStorage as FileStorageImage;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Navigation\Pagination;
use PH7\Framework\Util\Various;
use PH7\JustHttp\StatusCode;

class PhotogalleryController extends MainController
{
    private const ALBUMS_PER_PAGE = 12;

    public function index(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        $sSearch = trim((string) ($_GET['search'] ?? ''));
        $sOrder = $this->sanitizeOrder($_GET['order'] ?? 'createdDate');
        $iCurrentPage = max(1, (int) ($_GET[Pagination::REQUEST_PARAM_NAME] ?? 1));
        $iLimit = self::ALBUMS_PER_PAGE;
        $iOffset = ($iCurrentPage - 1) * $iLimit;

        $iTotal = $this->countAlbums($sSearch);
        $iTotalPages = max(1, (int) ceil($iTotal / $iLimit));

        $aAlbums = $this->fetchAlbums($sSearch, $sOrder, $iOffset, $iLimit);

        $sDataUrl = PH7_URL_DATA_SYS_MOD . 'picture/img/';

        $aData = [];
        foreach ($aAlbums as $oAlbum) {
            $aData[] = [
                'albumId' => (int) $oAlbum->albumId,
                'name' => $oAlbum->name ?? '',
                'description' => $oAlbum->description ?? '',
                'thumb' => $oAlbum->thumb ?? '',
                'username' => $oAlbum->username ?? '',
                'firstName' => $oAlbum->firstName ?? '',
                'sex' => $oAlbum->sex ?? '',
                'profileId' => (int) $oAlbum->profileId,
                'views' => (int) ($oAlbum->views ?? 0),
                'createdDate' => $oAlbum->createdDate ?? '',
                'thumb_url' => $sDataUrl . $oAlbum->username . '/' . $oAlbum->albumId . '/' . $oAlbum->thumb,
            ];
        }

        $this->jsonResponse([
            'status' => 'success',
            'total' => (int) $iTotal,
            'total_pages' => (int) $iTotalPages,
            'current_page' => (int) $iCurrentPage,
            'per_page' => self::ALBUMS_PER_PAGE,
            'albums' => $aData,
        ]);
    }

    public function create(): void
    {
        if (!UserCore::auth()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Not authenticated'], StatusCode::UNAUTHORIZED);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $sName = trim((string) ($_POST['name'] ?? ''));
        $sDescription = trim((string) ($_POST['description'] ?? ''));

        if ($sName === '') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Album name is required'], StatusCode::BAD_REQUEST);
            return;
        }

        if (!isset($_FILES['album']) || $_FILES['album']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Thumbnail file is required'], StatusCode::BAD_REQUEST);
            return;
        }

        $oPicture = new FileStorageImage($_FILES['album']['tmp_name']);
        if (!$oPicture->validate()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Invalid image file type'], StatusCode::BAD_REQUEST);
            return;
        }

        $oSession = new \PH7\Framework\Mvc\Request\Http\Session;
        $iProfileId = (int) $oSession->get('member_id');
        $sUsername = (string) $oSession->get('member_username');

        $sFileName = Various::genRnd($oPicture->getFileName(), 1) . '-thumb.' . $oPicture->getExt();

        $rStmt = Db::getInstance()->prepare('INSERT INTO' . Db::prefix(DbTableName::ALBUM_PICTURE) . '(profileId, name, description, thumb, createdDate, approved)
            VALUES (:profileId, :name, :description, :thumb, :createdDate, :approved)');
        $rStmt->bindValue(':profileId', $iProfileId, PDO::PARAM_INT);
        $rStmt->bindValue(':name', $sName, PDO::PARAM_STR);
        $rStmt->bindValue(':description', $sDescription, PDO::PARAM_STR);
        $rStmt->bindValue(':thumb', $sFileName, PDO::PARAM_STR);
        $rStmt->bindValue(':createdDate', date('Y-m-d H:i:s'), PDO::PARAM_STR);
        $rStmt->bindValue(':approved', '1', PDO::PARAM_STR);
        $rStmt->execute();
        $iAlbumId = (int) Db::getInstance()->lastInsertId();
        Db::free($rStmt);

        $oPicture->square(200);

        $sPath = PH7_PATH_PUBLIC_DATA_SYS_MOD . 'picture/img/' . $sUsername . PH7_DS . $iAlbumId . PH7_DS;
        (new \PH7\Framework\File\File)->createDir($sPath);
        $oPicture->save($sPath . $sFileName);

        $this->jsonResponse([
            'status' => 'success',
            'message' => 'Album created successfully',
            'albumId' => $iAlbumId,
        ]);
    }

    private function fetchAlbums(string $sSearch, string $sOrder, int $iOffset, int $iLimit): array
    {
        $sSearchParam = '%' . $sSearch . '%';
        $sSql = 'SELECT a.*, m.username, m.firstName, m.sex FROM'
            . Db::prefix(DbTableName::ALBUM_PICTURE) . ' AS a INNER JOIN'
            . Db::prefix(DbTableName::MEMBER) . ' AS m ON a.profileId = m.profileId WHERE a.approved = :approved';

        $aParams = [':approved' => '1'];

        if ($sSearch !== '') {
            $sSql .= ' AND (a.name LIKE :search OR a.description LIKE :search OR m.firstName LIKE :search)';
            $aParams[':search'] = $sSearchParam;
        }

        $sSql .= ' ORDER BY ' . $sOrder . ' DESC LIMIT :offset, :limit';

        $rStmt = Db::getInstance()->prepare($sSql);
        foreach ($aParams as $sKey => $mVal) {
            $rStmt->bindValue($sKey, $mVal, PDO::PARAM_STR);
        }
        $rStmt->bindParam(':offset', $iOffset, PDO::PARAM_INT);
        $rStmt->bindParam(':limit', $iLimit, PDO::PARAM_INT);
        $rStmt->execute();
        $aRows = $rStmt->fetchAll(PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $aRows ?: [];
    }

    private function countAlbums(string $sSearch): int
    {
        $sSearchParam = '%' . $sSearch . '%';
        $sSql = 'SELECT COUNT(a.albumId) FROM'
            . Db::prefix(DbTableName::ALBUM_PICTURE) . ' AS a INNER JOIN'
            . Db::prefix(DbTableName::MEMBER) . ' AS m ON a.profileId = m.profileId WHERE a.approved = :approved';

        $aParams = [':approved' => '1'];

        if ($sSearch !== '') {
            $sSql .= ' AND (a.name LIKE :search OR a.description LIKE :search OR m.firstName LIKE :search)';
            $aParams[':search'] = $sSearchParam;
        }

        $rStmt = Db::getInstance()->prepare($sSql);
        foreach ($aParams as $sKey => $mVal) {
            $rStmt->bindValue($sKey, $mVal, PDO::PARAM_STR);
        }
        $rStmt->execute();
        $iTotal = (int) $rStmt->fetchColumn();
        Db::free($rStmt);

        return $iTotal;
    }

    private function sanitizeOrder(string $sOrder): string
    {
        $aAllowed = ['createdDate', 'name'];
        return in_array($sOrder, $aAllowed, true) ? $sOrder : 'createdDate';
    }
}
