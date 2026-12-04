<h2>Understand the topic</h2>
<p>Pixels are a CSS length unit. An em used for font-size is relative to the inherited font size; an em used for many other properties is relative to the element font size. rem is relative to the root font size. To convert a target pixel font size to em, divide by the relevant parent font size. Nested em sizing can compound.</p>
<h2>Worked example</h2>
<pre><code>&lt;form id=&quot;converter&quot;&gt;
&lt;label for=&quot;px&quot;&gt;Target font size in CSS pixels&lt;/label&gt;&lt;br&gt;&lt;input id=&quot;px&quot; type=&quot;number&quot; min=&quot;0&quot; step=&quot;any&quot; value=&quot;24&quot; required&gt;&lt;br&gt;
&lt;label for=&quot;base&quot;&gt;Parent font size in CSS pixels&lt;/label&gt;&lt;br&gt;&lt;input id=&quot;base&quot; type=&quot;number&quot; min=&quot;0.01&quot; step=&quot;any&quot; value=&quot;16&quot; required&gt;&lt;br&gt;
&lt;button type=&quot;submit&quot;&gt;Convert&lt;/button&gt;&lt;/form&gt;&lt;p id=&quot;converted&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
const form = document.querySelector(&quot;#converter&quot;);
form.addEventListener(&quot;submit&quot;, event =&gt; {
  event.preventDefault();
  const px = Number(document.querySelector(&quot;#px&quot;).value), base = Number(document.querySelector(&quot;#base&quot;).value);
  document.querySelector(&quot;#converted&quot;).textContent = Number.isFinite(px) &amp;&amp; Number.isFinite(base) &amp;&amp; px &gt;= 0 &amp;&amp; base &gt; 0 ? (px / base).toFixed(4).replace(/\.?0+$/, &quot;&quot;) + &quot;em&quot; : &quot;Enter a non-negative target and a positive parent size.&quot;;
});
&lt;/script&gt;</code></pre>
<p>For a 24px target with a 16px parent, the result is 1.5em. This is a font-size conversion relative to the parent, not a universal measurement for every property.</p>
<h2>Practice</h2>
<p>Convert a 20px font size with a 16px parent, and explain what changes if the parent becomes 20px.</p>
<details><summary>Show a suggested answer</summary><pre><code>20 / 16 = 1.25em. With a 20px parent, 1.25em produces 25px instead of 20px.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume the base is always 16px or divide by zero. The correct base depends on the actual inherited size.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
