<?php
namespace App\Controller\Api;

use App\Entity\{Ascenseur, Immeuble, Inspection, Panne};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/api')]
#[IsGranted('ROLE_USER')]
class ParcController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private CsrfTokenManagerInterface $csrf) {}

    private function data(Request $r): array { return $r->toArray(); }
    private function validWrite(Request $r): ?JsonResponse {
        $token = $r->headers->get('X-CSRF-TOKEN', '');
        return $this->csrf->isTokenValid(new CsrfToken('api', $token)) ? null : $this->json(['error'=>'Jeton CSRF invalide.'], 403);
    }
    private function date(?string $v): ?\DateTimeImmutable {
        if (!$v) return null;
        try { return new \DateTimeImmutable($v); } catch (\Exception) { return null; }
    }
    private function building(Immeuble $b): array { return ['id'=>$b->getId(),'adresse'=>$b->getAdresse(),'nombreEtages'=>$b->getNombreEtages()]; }
    private function lift(Ascenseur $a): array {
        return ['id'=>$a->getId(),'numeroSerie'=>$a->getNumeroSerie(),'marque'=>$a->getMarque(),'chargeMaximale'=>$a->getChargeMaximale(),'dateMiseEnService'=>$a->getDateMiseEnService()?->format('Y-m-d'),'immeuble'=>$a->getImmeuble() ? $this->building($a->getImmeuble()) : null];
    }
    private function inspection(Inspection $i): array {
        $next = $i->getDateInspection()?->modify('+1 year');
        return ['id'=>$i->getId(),'ascenseurId'=>$i->getAscenseur()?->getId(),'numeroSerie'=>$i->getAscenseur()?->getNumeroSerie(),'dateInspection'=>$i->getDateInspection()?->format('Y-m-d'),'prochaineInspection'=>$next?->format('Y-m-d'),'resultat'=>$i->getResultat(),'observations'=>$i->getObservations()];
    }
    private function breakdown(Panne $p): array {
        return ['id'=>$p->getId(),'ascenseurId'=>$p->getAscenseur()?->getId(),'numeroSerie'=>$p->getAscenseur()?->getNumeroSerie(),'description'=>$p->getDescription(),'dateSignalement'=>$p->getDateSignalement()?->format(DATE_ATOM),'statut'=>$p->getStatut(),'dateResolution'=>$p->getDateResolution()?->format(DATE_ATOM)];
    }

    #[Route('/dashboard', methods:['GET'])]
    public function dashboard(): JsonResponse {
        $lifts=$this->em->getRepository(Ascenseur::class)->findAll();
        $inspections=$this->em->getRepository(Inspection::class)->findAll();
        $breakdowns=$this->em->getRepository(Panne::class)->findAll();
        $today=new \DateTimeImmutable('today');
        $due=0; foreach($inspections as $i) if($i->getDateInspection() && $i->getDateInspection()->modify('+1 year') <= $today) $due++;
        return $this->json(['ascenseurs'=>count($lifts),'immeubles'=>$this->em->getRepository(Immeuble::class)->count([]),'inspections'=>$due,'pannesOuvertes'=>count(array_filter($breakdowns,fn($p)=>$p->getStatut()!=='RESOLUE'))]);
    }

    #[Route('/immeubles', methods:['GET'])]
    public function buildings(): JsonResponse { return $this->json(array_map(fn($b)=>$this->building($b),$this->em->getRepository(Immeuble::class)->findBy([],['id'=>'DESC']))); }

    #[Route('/immeubles', methods:['POST'])]
    public function createBuilding(Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $d=$this->data($r); $address=trim((string)($d['adresse']??'')); $floors=filter_var($d['nombreEtages']??null,FILTER_VALIDATE_INT);
        if($address==='' || $floors===false || $floors<0) return $this->json(['error'=>'Adresse et nombre d’étages valides requis.'],422);
        $b=(new Immeuble())->setAdresse($address)->setNombreEtages($floors); $this->em->persist($b); $this->em->flush(); return $this->json($this->building($b),201);
    }

    #[Route('/immeubles/{id}', methods:['PUT','DELETE'])]
    public function updateBuilding(int $id, Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $b=$this->em->find(Immeuble::class,$id); if(!$b) return $this->json(['error'=>'Immeuble introuvable.'],404);
        if($r->isMethod('DELETE')) { if($this->em->getRepository(Ascenseur::class)->count(['immeuble'=>$b])) return $this->json(['error'=>'Déplacez ou supprimez les ascenseurs associés avant de supprimer cet immeuble.'],409); $this->em->remove($b); $this->em->flush(); return $this->json(['success'=>true]); }
        $d=$this->data($r); $address=trim((string)($d['adresse']??'')); $floors=filter_var($d['nombreEtages']??null,FILTER_VALIDATE_INT); if($address===''||$floors===false||$floors<0) return $this->json(['error'=>'Données invalides.'],422);
        $b->setAdresse($address)->setNombreEtages($floors); $this->em->flush(); return $this->json($this->building($b));
    }

    #[Route('/ascenseurs', methods:['GET'])]
    public function lifts(Request $r): JsonResponse {
        $qb=$this->em->getRepository(Ascenseur::class)->createQueryBuilder('a')->leftJoin('a.immeuble','b')->addSelect('b');
        $q=trim((string)$r->query->get('q','')); if($q!=='') $qb->andWhere('a.numeroSerie LIKE :q OR a.marque LIKE :q OR b.adresse LIKE :q')->setParameter('q','%'.$q.'%');
        if($r->query->get('immeuble')) $qb->andWhere('b.id = :bid')->setParameter('bid',(int)$r->query->get('immeuble'));
        return $this->json(array_map(fn($a)=>$this->lift($a),$qb->orderBy('a.id','DESC')->getQuery()->getResult()));
    }

    #[Route('/ascenseurs', methods:['POST'])]
    public function createLift(Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $d=$this->data($r); $b=$this->em->find(Immeuble::class,(int)($d['immeubleId']??0));
        $serial=trim((string)($d['numeroSerie']??'')); $brand=trim((string)($d['marque']??'')); $load=filter_var($d['chargeMaximale']??null,FILTER_VALIDATE_INT); $date=$this->date($d['dateMiseEnService']??null);
        if(!$b||$serial===''||$brand===''||$load===false||$load<1||!$date) return $this->json(['error'=>'Vérifiez le numéro de série, la marque, la charge, la date et l’immeuble.'],422);
        $a=(new Ascenseur())->setNumeroSerie($serial)->setMarque($brand)->setChargeMaximale($load)->setDateMiseEnService($date)->setImmeuble($b); $this->em->persist($a); $this->em->flush(); return $this->json($this->lift($a),201);
    }

    #[Route('/ascenseurs/{id}', methods:['PUT','DELETE'])]
    public function updateLift(int $id, Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $a=$this->em->find(Ascenseur::class,$id); if(!$a) return $this->json(['error'=>'Ascenseur introuvable.'],404);
        if($r->isMethod('DELETE')) { $this->em->remove($a); $this->em->flush(); return $this->json(['success'=>true]); }
        $d=$this->data($r); $b=$this->em->find(Immeuble::class,(int)($d['immeubleId']??0)); $load=filter_var($d['chargeMaximale']??null,FILTER_VALIDATE_INT); $date=$this->date($d['dateMiseEnService']??null); $serial=trim((string)($d['numeroSerie']??'')); $brand=trim((string)($d['marque']??''));
        if(!$b||$serial===''||$brand===''||$load===false||$load<1||!$date) return $this->json(['error'=>'Données invalides.'],422);
        $a->setNumeroSerie($serial)->setMarque($brand)->setChargeMaximale($load)->setDateMiseEnService($date)->setImmeuble($b); $this->em->flush(); return $this->json($this->lift($a));
    }

    #[Route('/inspections', methods:['GET'])]
    public function inspections(): JsonResponse { return $this->json(array_map(fn($i)=>$this->inspection($i),$this->em->getRepository(Inspection::class)->findBy([],['dateInspection'=>'DESC']))); }

    #[Route('/inspections', methods:['POST'])]
    public function createInspection(Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $d=$this->data($r); $a=$this->em->find(Ascenseur::class,(int)($d['ascenseurId']??0)); $date=$this->date($d['dateInspection']??null); $result=$d['resultat']??'CONFORME';
        if(!$a||!$date||!in_array($result,['CONFORME','ARRET_IMMEDIAT','INSPECTION_IMMINENTE'],true)) return $this->json(['error'=>'Données d’inspection invalides.'],422);
        $i=(new Inspection())->setAscenseur($a)->setDateInspection($date)->setResultat($result)->setObservations(trim((string)($d['observations']??'')) ?: null); $this->em->persist($i); $this->em->flush(); return $this->json($this->inspection($i),201);
    }

    #[Route('/pannes', methods:['GET'])]
    public function breakdowns(): JsonResponse { return $this->json(array_map(fn($p)=>$this->breakdown($p),$this->em->getRepository(Panne::class)->findBy([],['dateSignalement'=>'DESC']))); }

    #[Route('/pannes', methods:['POST'])]
    public function createBreakdown(Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $d=$this->data($r); $a=$this->em->find(Ascenseur::class,(int)($d['ascenseurId']??0)); $desc=trim((string)($d['description']??''));
        if(!$a||$desc==='') return $this->json(['error'=>'Ascenseur et description requis.'],422);
        $p=(new Panne())->setAscenseur($a)->setDescription($desc)->setDateSignalement(new \DateTimeImmutable())->setStatut('OUVERTE'); $this->em->persist($p); $this->em->flush(); return $this->json($this->breakdown($p),201);
    }

    #[Route('/pannes/{id}', methods:['PATCH','DELETE'])]
    public function updateBreakdown(int $id, Request $r): JsonResponse {
        if($e=$this->validWrite($r)) return $e; $p=$this->em->find(Panne::class,$id); if(!$p) return $this->json(['error'=>'Panne introuvable.'],404);
        if($r->isMethod('DELETE')) { $this->em->remove($p); $this->em->flush(); return $this->json(['success'=>true]); }\n        $status=$this->data($r)['statut']??''; if(!in_array($status,['OUVERTE','EN_COURS','RESOLUE'],true)) return $this->json(['error'=>'Statut invalide.'],422);
        $p->setStatut($status)->setDateResolution($status==='RESOLUE'?new \DateTimeImmutable():null); $this->em->flush(); return $this->json($this->breakdown($p));
    }
}
