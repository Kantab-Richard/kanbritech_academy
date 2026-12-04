<h2>Understand the topic</h2>
<p>A page layout combines semantic regions and CSS. header introduces a page or section, nav contains navigation, main holds the dominant content, aside holds related material, and footer provides concluding information. These elements do not automatically create columns. Use CSS Grid or Flexbox for placement while keeping the source order logical.</p>
<h2>Worked example</h2>
<pre><code>&lt;header&gt;&lt;h1&gt;Community Library&lt;/h1&gt;&lt;/header&gt;
&lt;nav aria-label=&quot;Main&quot;&gt;&lt;a href=&quot;#news&quot;&gt;News&lt;/a&gt;&lt;/nav&gt;
&lt;main id=&quot;news&quot;&gt;&lt;h2&gt;Library news&lt;/h2&gt;&lt;p&gt;New books arrived this week.&lt;/p&gt;&lt;/main&gt;
&lt;aside&gt;&lt;h2&gt;Related event&lt;/h2&gt;&lt;p&gt;Saturday reading club&lt;/p&gt;&lt;/aside&gt;
&lt;footer&gt;&lt;p&gt;Contact the library reception.&lt;/p&gt;&lt;/footer&gt;</code></pre>
<p>Each region describes its purpose. The document remains readable in source order before CSS adds a multi-column layout.</p>
<h2>Practice</h2>
<p>Create a main region with two independently headed sections.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;main&gt;&lt;h1&gt;Membership&lt;/h1&gt;&lt;section&gt;&lt;h2&gt;Benefits&lt;/h2&gt;&lt;p&gt;Borrow books.&lt;/p&gt;&lt;/section&gt;&lt;section&gt;&lt;h2&gt;Join&lt;/h2&gt;&lt;p&gt;Visit reception.&lt;/p&gt;&lt;/section&gt;&lt;/main&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use tables for page layout or add semantic elements merely because their tag names sound like visual positions.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
