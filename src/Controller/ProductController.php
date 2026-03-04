<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    // ================= SHOP PAGE =================
    #[Route('/product/shop', name: 'app_shop')]
    public function shop(ProductRepository $productRepository, Request $request): Response
    {
        $search = $request->query->get('search');

        if ($search) {

            $products = $productRepository->createQueryBuilder('p')
                ->where('p.name LIKE :search')
                ->setParameter('search', '%' . $search . '%')
                ->getQuery()
                ->getResult();
        } else {
            $products = $productRepository->findAll();
        }

        return $this->render('shop/index.html.twig', [
            'products' => $products
        ]);
    }

    // ================= CART ADD =================
    #[Route('/product/cart/add/{id}', name: 'cart_add')]
    public function addToCart($id, ProductRepository $productRepository, Request $request): Response
    {
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        $product = $productRepository->find($id);

        if (!$product) {
            return $this->redirectToRoute('app_shop');
        }

        if (isset($cart[$id])) {
            $cart[$id]['quantity']++;
        } else {
            $cart[$id] = [
                'product' => $product,
                'quantity' => 1
            ];
        }

        $session->set('cart', $cart);

        return $this->redirectToRoute('app_shop');
    }

    // ================= CART REMOVE =================
    #[Route('/product/cart/remove/{id}', name: 'cart_remove')]
    public function remove($id, Request $request): Response
    {
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        if (isset($cart[$id])) {

            if ($cart[$id]['quantity'] > 1) {
                $cart[$id]['quantity']--;
            } else {
                unset($cart[$id]);
            }
        }

        $session->set('cart', $cart);

        return $this->redirectToRoute('app_cart');
    }
    #[Route('/order', name: 'app_order')]
    public function order(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->render('shop/order.html.twig');
    }
    #[Route('/payment/card', name: 'app_payment_card')]
public function cardForm(): Response
{
    $this->denyAccessUnlessGranted('ROLE_USER');

    return $this->render('shop/card_form.html.twig');
}
#[Route('/delivery/form', name: 'app_delivery_form')]
public function deliveryForm(): Response
{
    $this->denyAccessUnlessGranted('ROLE_USER');

    return $this->render('shop/delivery_form.html.twig');
}
    // ================= CART PAGE =================
    #[Route('/product/cart', name: 'app_cart')]
    public function cart(Request $request): Response
    {
        $session = $request->getSession();

        return $this->render('shop/cart.html.twig', [
            'cart' => $session->get('cart', [])
        ]);
    }

    // ================= ADMIN LIST =================
    #[Route('/admin/product', name: 'app_product_index')]
    public function index(ProductRepository $productRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('product/index.html.twig', [
            'products' => $productRepository->findAll()
        ]);
    }

    // ================= CREATE PRODUCT =================
    #[Route('/admin/product/new', name: 'app_product_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $product = new Product();

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {

                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('uploads_directory'),
                    $newFilename
                );

                $product->setImage($newFilename);
            }

            $entityManager->persist($product);
            $entityManager->flush();

            return $this->redirectToRoute('app_product_index');
        }

        return $this->render('product/new.html.twig', [
            'form' => $form->createView()
        ]);
    }

    // ================= EDIT PRODUCT =================
    #[Route('/admin/product/edit/{id}', name: 'app_product_edit')]
    public function edit(Product $product, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {

                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('uploads_directory'),
                    $newFilename
                );

                $product->setImage($newFilename);
            }

            $entityManager->flush();

            return $this->redirectToRoute('app_product_index');
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form->createView()
        ]);
    }

    // ================= DELETE PRODUCT =================
    #[Route('/admin/product/delete/{id}', name: 'app_product_delete')]
    public function delete(Product $product, EntityManagerInterface $entityManager, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete' . $product->getId(), $request->request->get('_token'))) {

            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_product_index');
    }
}
