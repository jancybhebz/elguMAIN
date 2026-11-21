<?php

namespace App\Controllers;

class MenuPage extends BaseController
{
    public function index(string $menuSlug, ?string $submenuSlug = null)
    {
        $menu = $this->ApplicationModel->getMenuByUrl($menuSlug);
        if ($menu === null) {
            return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'Page not found.']));
        }

        $title = $menu['title'];
        if ($submenuSlug !== null) {
            $submenu = $this->ApplicationModel->getSubmenuByUrl((int) $menu['id'], $submenuSlug);
            if ($submenu === null) {
                return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'Page not found.']));
            }
            $title = $submenu['title'];
        }

        return view('pages/commons/menu_page', array_merge($this->data, [
            'title' => $title,
        ]));
    }
}
